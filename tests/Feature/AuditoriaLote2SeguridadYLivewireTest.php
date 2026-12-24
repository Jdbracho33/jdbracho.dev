<?php

namespace Tests\Feature;

use App\Enums\EstadoComentarioEnum;
use App\Enums\EstadoPublicacionEnum;
use App\Enums\NivelCursoEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\TipoBloquePaginaEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Livewire\Academia\AulaVirtual;
use App\Livewire\Admin\EditorPagina;
use App\Livewire\Admin\ExploradorCms;
use App\Livewire\Admin\GestionCanal;
use App\Livewire\Admin\GestionConfiguracionSitio;
use App\Livewire\Admin\GestionCursos;
use App\Livewire\Admin\GestionPortafolio;
use App\Livewire\Admin\GestionProgramas;
use App\Livewire\Publico\CajaComentarios;
use App\Livewire\Publico\ListaBlog;
use App\Models\ArchivoMedia;
use App\Models\Articulo;
use App\Models\BloquePagina;
use App\Models\Comentario;
use App\Models\Curso;
use App\Models\DescargaPrograma;
use App\Models\Leccion;
use App\Models\ModuloCurso;
use App\Models\Programa;
use App\Models\ProyectoPortafolio;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\VersionPrograma;
use App\Services\ServicioCarpetas;
use App\Services\ServicioPaginas;
use Database\Seeders\PermisosBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class AuditoriaLote2SeguridadYLivewireTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $superAdmin;

    private Usuario $editor;

    private Usuario $estudiante;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosBaseSeeder::class);

        $rolSuper = Rol::where('clave', Rol::CLAVE_SUPER_ADMIN)->firstOrFail();
        $this->superAdmin = Usuario::factory()->create();
        $this->superAdmin->roles()->attach($rolSuper->id);

        $rolEditor = Rol::where('clave', Rol::CLAVE_EDITOR_INSTRUCTOR)->firstOrFail();
        $this->editor = Usuario::factory()->create();
        $this->editor->roles()->attach($rolEditor->id);

        $rolEst = Rol::where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->firstOrFail();
        $this->estudiante = Usuario::factory()->create();
        $this->estudiante->roles()->attach($rolEst->id);
    }

    public function test_super_admin_suspendido_recibe_403_en_rutas_admin_perfil_e_inscripcion(): void
    {
        $rolSuper = Rol::where('clave', Rol::CLAVE_SUPER_ADMIN)->firstOrFail();
        $suspendido = Usuario::factory()->inactivo()->create();
        $suspendido->roles()->attach($rolSuper->id);

        $curso = Curso::query()->create([
            'titulo' => 'Curso Seguridad',
            'slug' => 'curso-seguridad',
            'nivel_id' => NivelCursoEnum::PRINCIPIANTE->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);

        $this->actingAs($suspendido)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($suspendido)->get(route('admin.usuarios'))->assertForbidden();
        $this->actingAs($suspendido)->get(route('cuenta.perfil'))->assertForbidden();
        $this->actingAs($suspendido)->post(route('cursos.inscribir', ['slug' => $curso->slug]))->assertForbidden();
        $this->actingAs($suspendido)->get(route('aula.ver', ['curso' => $curso->slug]))->assertForbidden();
    }

    public function test_contenido_privado_no_se_filtra_en_inicio_buscador_programas_blog_cms_ni_sitemap(): void
    {
        $programaPrivado = Programa::query()->create([
            'nombre' => 'Herramienta Secreta Interna',
            'slug' => 'herramienta-secreta-interna',
            'resumen' => 'Solo para equipo interno.',
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PRIVADA->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'es_producto_estrella' => true,
            'destacado' => true,
        ]);

        Articulo::query()->create([
            'titulo' => 'Manual Confidencial Interno',
            'slug' => 'manual-confidencial-interno',
            'extracto' => 'Contenido restringido al equipo editorial.',
            'contenido_markdown' => '## Privado',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PRIVADA->value,
            'publicado_en' => now(),
        ]);

        $servicioCarpetas = app(ServicioCarpetas::class);
        $servicioPaginas = app(ServicioPaginas::class);

        $carpetaPrivada = $servicioCarpetas->crear([
            'nombre' => 'Boveda Interna',
            'slug' => 'boveda-interna',
            'visibilidad_id' => VisibilidadContenidoEnum::PRIVADA->value,
            'mostrar_en_portada' => true,
        ], $this->editor);

        $paginaHijaPublica = $servicioPaginas->crear([
            'carpeta_id' => $carpetaPrivada->id,
            'titulo' => 'Clave Maestra Oculta',
            'slug' => 'clave-maestra-oculta',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
        ], $this->editor);

        // Inicio y buscador no filtran contenido privado
        $this->get(route('inicio'))
            ->assertOk()
            ->assertDontSee('Herramienta Secreta Interna')
            ->assertDontSee('Manual Confidencial Interno')
            ->assertDontSee('Boveda Interna');

        $this->get(route('buscar', ['q' => 'Interna']))
            ->assertOk()
            ->assertDontSee('Herramienta Secreta Interna')
            ->assertDontSee('Boveda Interna');

        $this->get(route('buscar', ['q' => 'Clave Maestra']))
            ->assertOk()
            ->assertDontSee('Clave Maestra Oculta');

        $this->get(route('buscar', ['q' => 'Confidencial']))
            ->assertOk()
            ->assertDontSee('Manual Confidencial Interno');

        // Programas y Blog respetan visibilidad
        $this->get(route('programas.index'))
            ->assertOk()
            ->assertDontSee('Herramienta Secreta Interna');
        $this->get(route('programas.mostrar', ['slug' => $programaPrivado->slug]))
            ->assertRedirect(route('login'));
        $this->actingAs($this->estudiante)
            ->get(route('programas.mostrar', ['slug' => $programaPrivado->slug]))
            ->assertForbidden();

        Livewire::test(ListaBlog::class)
            ->assertDontSee('Manual Confidencial Interno');

        // Herencia de visibilidad de carpeta padre en CMS y exclusión del sitemap
        auth()->logout();
        $this->get('/'.$paginaHijaPublica->ruta_completa)->assertRedirect(route('login'));
        $this->actingAs($this->estudiante)
            ->get('/'.$paginaHijaPublica->ruta_completa)
            ->assertForbidden();
        $this->actingAs($this->editor)
            ->get('/'.$paginaHijaPublica->ruta_completa)
            ->assertOk();

        $this->get(route('seo.sitemap'))
            ->assertOk()
            ->assertDontSee('boveda-interna')
            ->assertDontSee('clave-maestra-oculta');
    }

    public function test_descarga_sin_recurso_valido_devuelve_404_sin_contabilizar_y_bloquea_javascript(): void
    {
        $programa = Programa::query()->create([
            'nombre' => 'Utilidad Sin Archivo',
            'slug' => 'utilidad-sin-archivo',
            'resumen' => 'Prueba de enlace inseguro.',
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);

        $version = VersionPrograma::query()->create([
            'programa_id' => $programa->id,
            'numero_version' => 'v1.0.0',
            'url_externa' => 'javascript:alert(1)',
            'es_actual' => true,
            'publicado_en' => now(),
        ]);

        $this->get(route('programas.descargar', ['slug' => $programa->slug]))->assertNotFound();

        $this->assertSame(0, $programa->fresh()->descargas_totales);
        $this->assertSame(0, $version->fresh()->descargas);
        $this->assertSame(0, DescargaPrograma::count());
    }

    public function test_editor_pagina_exige_permiso_y_sanitiza_urls_en_bloques_y_portada(): void
    {
        $pagina = app(ServicioPaginas::class)->crear([
            'titulo' => 'Landing Prueba',
            'slug' => 'landing-prueba',
        ], $this->editor);

        // Usuario sin permiso explorador.gestionar recibe 403 incluso instanciando el componente directamente
        Livewire::actingAs($this->estudiante)
            ->test(EditorPagina::class, ['pagina' => $pagina])
            ->assertForbidden();

        // Editor: portada javascript: rechazada y URLs peligrosas dentro de bloque HERO limpiadas
        Livewire::actingAs($this->editor)
            ->test(EditorPagina::class, ['pagina' => $pagina])
            ->set('imagen_portada', 'javascript:alert(1)')
            ->call('guardarMetadatos')
            ->assertHasErrors(['imagen_portada'])
            ->set('tipoNuevoBloque', TipoBloquePaginaEnum::HERO->value)
            ->call('agregarBloque')
            ->set('bloqueContenido.boton_primario_url', 'javascript:alert(1)')
            ->set('bloqueContenido.boton_secundario_url', '/programas')
            ->call('guardarBloque')
            ->assertHasNoErrors();

        $hero = BloquePagina::where('pagina_id', $pagina->id)->firstOrFail();
        $this->assertSame('', $hero->contenido_json['boton_primario_url']);
        $this->assertSame('/programas', $hero->contenido_json['boton_secundario_url']);
    }

    public function test_explorador_cms_rechaza_subida_de_svg_xss(): void
    {
        Storage::fake('public');

        $svgMalicioso = UploadedFile::fake()->createWithContent(
            'xss.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
        );

        Livewire::actingAs($this->editor)
            ->test(ExploradorCms::class)
            ->set('archivoSubida', $svgMalicioso)
            ->call('subirMedia')
            ->assertHasErrors(['archivoSubida']);

        $this->assertSame(0, ArchivoMedia::count());
    }

    public function test_aula_virtual_protege_propiedades_locked_y_bloquea_leccion_oculta(): void
    {
        $curso = Curso::query()->create([
            'titulo' => 'Curso Aula Segura',
            'slug' => 'curso-aula-segura',
            'nivel_id' => NivelCursoEnum::PRINCIPIANTE->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);
        $modulo = ModuloCurso::query()->create(['curso_id' => $curso->id, 'titulo' => 'M1', 'orden' => 1]);
        $leccionPublica = Leccion::query()->create([
            'modulo_curso_id' => $modulo->id,
            'titulo' => 'Visible',
            'slug' => 'visible',
            'orden' => 1,
            'publicada' => true,
        ]);
        $leccionOculta = Leccion::query()->create([
            'modulo_curso_id' => $modulo->id,
            'titulo' => 'Borrador Interno',
            'slug' => 'borrador-interno',
            'orden' => 2,
            'publicada' => false,
        ]);

        // Estudiante no puede cambiar a una lección no publicada
        Livewire::actingAs($this->estudiante)
            ->test(AulaVirtual::class, ['curso' => $curso->slug])
            ->assertSet('leccionActivaId', $leccionPublica->id)
            ->call('seleccionarLeccion', $leccionOculta->id)
            ->assertSet('leccionActivaId', $leccionPublica->id);

        // Progreso y certificado están bloqueados con #[Locked]
        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::actingAs($this->estudiante)
            ->test(AulaVirtual::class, ['curso' => $curso->slug])
            ->set('progresoPorcentaje', 100);
    }

    public function test_caja_comentarios_rechaza_html_vacio_y_modera_usuario_suspendido(): void
    {
        $articulo = Articulo::query()->create([
            'titulo' => 'Artículo Comentable',
            'slug' => 'articulo-comentable',
            'extracto' => 'Extracto de prueba para comentarios.',
            'contenido_markdown' => '## Contenido',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
        ]);

        Livewire::test(CajaComentarios::class, ['tipoModelo' => Articulo::class, 'modeloId' => $articulo->id])
            ->set('autor_nombre', 'Usuario Prueba')
            ->set('contenido', '<p><b></b></p>')
            ->call('publicarComentario')
            ->assertHasErrors(['contenido']);

        $suspendido = Usuario::factory()->inactivo()->create(['nombre' => 'Cuenta Inactiva']);
        Livewire::actingAs($suspendido)
            ->test(CajaComentarios::class, ['tipoModelo' => Articulo::class, 'modeloId' => $articulo->id])
            ->set('contenido', 'Comentario desde cuenta suspendida')
            ->call('publicarComentario')
            ->assertHasNoErrors();

        $comentario = Comentario::where('usuario_id', $suspendido->id)->firstOrFail();
        $this->assertSame(EstadoComentarioEnum::PENDIENTE, $comentario->estado_comentario_id);
    }

    public function test_gestion_portafolio_resetea_paginacion_personalizada_y_valida_urls_seguras(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            ProyectoPortafolio::query()->create([
                'titulo' => "Proyecto Numero {$i}",
                'slug' => "proyecto-numero-{$i}",
                'categoria' => 'Web',
                'resumen' => "Resumen descriptivo del proyecto número {$i}.",
                'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
                'orden' => $i,
            ]);
        }

        Livewire::actingAs($this->editor)
            ->test(GestionPortafolio::class)
            ->set('paginators.pag_proyectos', 2)
            ->set('busqueda', 'Proyecto Numero 1')
            ->assertSee('Proyecto Numero 1');

        Livewire::actingAs($this->editor)
            ->test(GestionPortafolio::class)
            ->call('abrirModalCrearProyecto')
            ->set('proyecto_titulo', 'Proyecto URL Insegura')
            ->set('proyecto_resumen', 'Resumen válido de al menos diez caracteres.')
            ->set('proyecto_url_demo', 'javascript:alert(1)')
            ->set('proyecto_imagen_portada', 'javascript:alert(2)')
            ->call('guardarProyecto')
            ->assertHasErrors(['proyecto_url_demo', 'proyecto_imagen_portada']);
    }

    public function test_validacion_de_urls_http_y_ids_de_cursos_en_admin_y_locked_en_configuracion(): void
    {
        Livewire::actingAs($this->editor)
            ->test(GestionCursos::class)
            ->set('ruta_nombre', 'Ruta Con Curso Inexistente')
            ->set('ruta_cursos_ids', [999999])
            ->call('crearRuta')
            ->assertHasErrors(['ruta_cursos_ids.0']);

        $programa = Programa::query()->create([
            'nombre' => 'App Validacion',
            'slug' => 'app-validacion',
            'resumen' => 'Prueba de validación de URL externa.',
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);

        Livewire::actingAs($this->editor)
            ->test(GestionProgramas::class)
            ->call('verVersionesDe', $programa->id)
            ->call('abrirModalCrearVersion')
            ->set('numero_version', 'v1.0.0')
            ->set('url_externa', 'javascript:alert(1)')
            ->call('guardarVersion')
            ->assertHasErrors(['url_externa']);

        Livewire::actingAs($this->editor)
            ->test(GestionCanal::class)
            ->call('abrirModalCrear')
            ->set('titulo', 'Video Inválido')
            ->set('resumen', 'Resumen válido de prueba para el canal.')
            ->set('url_video', 'javascript:alert(1)')
            ->call('guardar')
            ->assertHasErrors(['url_video']);

        Livewire::actingAs($this->superAdmin)
            ->test(GestionConfiguracionSitio::class)
            ->set('url_github', 'javascript:alert(1)')
            ->call('guardar')
            ->assertHasErrors(['url_github']);

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::actingAs($this->superAdmin)
            ->test(GestionConfiguracionSitio::class)
            ->set('logoClaroActual', 'https://evil.com/fake.png');
    }
}
