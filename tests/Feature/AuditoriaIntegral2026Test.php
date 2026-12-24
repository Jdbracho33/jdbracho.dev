<?php

namespace Tests\Feature;

use App\Enums\EstadoComentarioEnum;
use App\Enums\EstadoPublicacionEnum;
use App\Enums\NivelCursoEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\TipoBloquePaginaEnum;
use App\Enums\TipoContenidoLeccionEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Livewire\Academia\AulaVirtual;
use App\Livewire\Admin\EditorPagina;
use App\Livewire\Admin\GestionBlog;
use App\Livewire\Admin\GestionCursos;
use App\Livewire\Admin\GestionProgramas;
use App\Livewire\Admin\GestionUsuarios;
use App\Livewire\Publico\CajaComentarios;
use App\Models\Articulo;
use App\Models\BloquePagina;
use App\Models\Carpeta;
use App\Models\CategoriaContenido;
use App\Models\Certificado;
use App\Models\Comentario;
use App\Models\ConfiguracionSitio;
use App\Models\Curso;
use App\Models\InscripcionCurso;
use App\Models\Leccion;
use App\Models\ModuloCurso;
use App\Models\Pagina;
use App\Models\Programa;
use App\Models\ProgresoLeccion;
use App\Models\Rol;
use App\Models\SolicitudLicencia;
use App\Models\Usuario;
use App\Models\VersionPrograma;
use App\Services\ServicioAcademia;
use App\Services\ServicioSanitizadorHtml;
use Database\Seeders\PermisosBaseSeeder;
use Database\Seeders\ProduccionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class AuditoriaIntegral2026Test extends TestCase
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
        $rolEditor = Rol::where('clave', Rol::CLAVE_EDITOR_INSTRUCTOR)->firstOrFail();
        $rolEstudiante = Rol::where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->firstOrFail();

        $this->superAdmin = Usuario::factory()->create(['nombre' => 'Super Jefe', 'email' => 'super@audit.local']);
        $this->superAdmin->roles()->attach($rolSuper->id);

        $this->editor = Usuario::factory()->create(['nombre' => 'Editor Delegado', 'email' => 'editor@audit.local']);
        $this->editor->roles()->attach($rolEditor->id);

        $this->estudiante = Usuario::factory()->create(['nombre' => 'Estudiante Real', 'email' => 'est@audit.local']);
        $this->estudiante->roles()->attach($rolEstudiante->id);
    }

    public function test_no_superadmin_no_puede_escalar_a_superadmin_ni_editar_o_suspender_superadmin(): void
    {
        $rolSuper = Rol::where('clave', Rol::CLAVE_SUPER_ADMIN)->firstOrFail();
        $rolEstudiante = Rol::where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->firstOrFail();

        // Delegar usuarios.gestionar a un Editor que NO es Super Administrador
        $this->editor->otorgarPermisoDirecto('usuarios.ver');
        $this->editor->otorgarPermisoDirecto('usuarios.gestionar');

        // 1. No puede crear un usuario con rol Super Administrador
        Livewire::actingAs($this->editor)
            ->test(GestionUsuarios::class)
            ->call('abrirModalCrear')
            ->set('nombre', 'Intento Escalada')
            ->set('email', 'escalada@audit.local')
            ->set('rol_id', $rolSuper->id)
            ->set('password', 'ClaveSegura123!')
            ->call('guardarUsuario')
            ->assertForbidden();

        // 2. No puede abrir edición ni suspender a un Super Administrador existente
        Livewire::actingAs($this->editor)
            ->test(GestionUsuarios::class)
            ->call('abrirModalEditar', $this->superAdmin->id)
            ->assertForbidden();

        Livewire::actingAs($this->editor)
            ->test(GestionUsuarios::class)
            ->call('alternarEstadoUsuario', $this->superAdmin->id)
            ->assertForbidden();

        // 3. Sí puede editar un estudiante normal sin promoverlo a Super Admin
        Livewire::actingAs($this->editor)
            ->test(GestionUsuarios::class)
            ->call('abrirModalEditar', $this->estudiante->id)
            ->set('nombre', 'Estudiante Editado')
            ->set('rol_id', $rolEstudiante->id)
            ->call('guardarUsuario')
            ->assertHasNoErrors();

        $this->assertSame('Estudiante Editado', $this->estudiante->fresh()->nombre);
    }

    public function test_superadmin_inactivo_puede_ser_degradado_si_existe_otro_superadmin_activo(): void
    {
        $rolSuper = Rol::where('clave', Rol::CLAVE_SUPER_ADMIN)->firstOrFail();
        $rolEditor = Rol::where('clave', Rol::CLAVE_EDITOR_INSTRUCTOR)->firstOrFail();

        $superInactivo = Usuario::factory()->inactivo()->create(['email' => 'inactivo-sa@audit.local']);
        $superInactivo->roles()->attach($rolSuper->id);

        // Solo existe 1 super admin activo ($this->superAdmin), pero degradar al INACTIVO debe permitirse
        Livewire::actingAs($this->superAdmin)
            ->test(GestionUsuarios::class)
            ->call('abrirModalEditar', $superInactivo->id)
            ->set('rol_id', $rolEditor->id)
            ->set('activo', false)
            ->call('guardarUsuario')
            ->assertHasNoErrors();

        $this->assertFalse($superInactivo->fresh('roles')->esSuperAdmin());
    }

    public function test_gestion_programas_cierra_modal_solicitud_promueve_version_y_sanitiza_descarga(): void
    {
        Storage::fake('local');

        $programa = Programa::query()->create([
            'nombre' => 'App Auditoría',
            'slug' => 'app-auditoria',
            'categoria' => 'Utilidad',
            'resumen' => 'Resumen del programa de pruebas.',
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
        ]);

        Storage::disk('local')->put('programas/app-auditoria/v1.zip', 'contenido-v1');
        Storage::disk('local')->put('programas/app-auditoria/v2.zip', 'contenido-v2');

        $v1 = VersionPrograma::query()->create([
            'programa_id' => $programa->id,
            'numero_version' => 'v1.0.0',
            'ruta_archivo_local' => 'programas/app-auditoria/v1.zip',
            'nombre_archivo_descarga' => '..\\evil/app"v1.zip',
            'es_actual' => false,
        ]);
        $v2 = VersionPrograma::query()->create([
            'programa_id' => $programa->id,
            'numero_version' => 'v2.0.0',
            'ruta_archivo_local' => 'programas/app-auditoria/v2.zip',
            'nombre_archivo_descarga' => 'app-v2.zip',
            'es_actual' => true,
        ]);

        $solicitud = SolicitudLicencia::query()->create([
            'programa_id' => $programa->id,
            'nombre' => 'Cliente Test',
            'whatsapp' => '+584121234567',
            'correo' => 'cliente@audit.local',
            'plan_solicitado' => 'Licencia Comercial',
            'mensaje' => 'Requiero 5 equipos en sucursal.',
        ]);

        // 1. cerrarGestionSolicitud cierra modal sin violar #[Locked]
        Livewire::actingAs($this->editor)
            ->test(GestionProgramas::class)
            ->call('abrirGestionSolicitud', $solicitud->id)
            ->assertSet('solicitudEditandoId', $solicitud->id)
            ->assertSee('Requiero 5 equipos en sucursal.')
            ->call('cerrarGestionSolicitud')
            ->assertSet('solicitudEditandoId', null);

        // 2. Eliminar la versión es_actual promueve automáticamente la versión restante
        Livewire::actingAs($this->editor)
            ->test(GestionProgramas::class)
            ->call('eliminarVersion', $v2->id)
            ->assertHasNoErrors();

        $this->assertTrue($v1->fresh()->es_actual);

        // 3. Descarga sanitiza nombre_archivo_descarga con barras/comillas
        $resp = $this->get(route('programas.descargar', ['slug' => $programa->slug]));
        $resp->assertOk();
        $disposition = (string) $resp->headers->get('content-disposition');
        $this->assertStringNotContainsString('\\', $disposition);
        $this->assertStringNotContainsString('..', $disposition);
    }

    public function test_gestion_cursos_bloquea_path_traversal_limpia_comentarios_y_valida_categoria_duplicada(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('marca/logo-importante.png', 'png-falso');

        $curso = Curso::query()->create([
            'titulo' => 'Curso Seguridad',
            'slug' => 'curso-seguridad',
            'nivel_id' => NivelCursoEnum::INTERMEDIO->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);
        $modulo = ModuloCurso::query()->create(['curso_id' => $curso->id, 'titulo' => 'M1', 'orden' => 1]);

        // 1. Intento de path traversal en etapa de lección es rechazado y no borra marca/logo-importante.png
        Livewire::actingAs($this->editor)
            ->test(GestionCursos::class)
            ->call('gestionarTemario', $curso->id)
            ->call('abrirModalLeccion', $modulo->id, TipoContenidoLeccionEnum::ETAPAS->value)
            ->set('leccion_titulo', 'Lección Traversal')
            ->set('leccion_etapas', [[
                'id' => 'et1',
                'tipo' => 'imagen',
                'titulo' => 'Etapa Maliciosa',
                'contenido' => '',
                'imagen' => 'cursos/lecciones/../../marca/logo-importante.png',
                'imagen_leyenda' => '',
                'video_url' => '',
                'video_archivo' => '',
                'enlace_url' => '',
                'enlace_titulo' => '',
            ]])
            ->call('guardarLeccion')
            ->assertHasErrors(['leccion_etapas.0.imagen']);

        Storage::disk('public')->assertExists('marca/logo-importante.png');

        // 2. Rechaza archivo binario disfrazado de .txt
        $binarioTxt = UploadedFile::fake()->createWithContent('malo.txt', "\x00\x01\xFFbinario");
        Livewire::actingAs($this->editor)
            ->test(GestionCursos::class)
            ->call('gestionarTemario', $curso->id)
            ->call('abrirModalLeccion', $modulo->id, TipoContenidoLeccionEnum::ESCRITO->value)
            ->set('archivoEscritoLeccion', $binarioTxt)
            ->assertHasErrors(['archivoEscritoLeccion']);

        // 3. Eliminar lección borra comentarios polimórficos y recalcula progreso del estudiante
        $lec1 = Leccion::query()->create([
            'modulo_curso_id' => $modulo->id,
            'titulo' => 'L1',
            'slug' => 'l1',
            'orden' => 1,
            'publicada' => true,
        ]);
        $lec2 = Leccion::query()->create([
            'modulo_curso_id' => $modulo->id,
            'titulo' => 'L2',
            'slug' => 'l2',
            'orden' => 2,
            'publicada' => true,
        ]);

        $inscripcion = InscripcionCurso::query()->create([
            'usuario_id' => $this->estudiante->id,
            'curso_id' => $curso->id,
            'progreso_porcentaje' => 50,
        ]);
        ProgresoLeccion::query()->create([
            'inscripcion_curso_id' => $inscripcion->id,
            'usuario_id' => $this->estudiante->id,
            'leccion_id' => $lec1->id,
            'completada' => true,
            'completada_en' => now(),
        ]);
        $comentarioHuerfano = Comentario::query()->create([
            'comentable_type' => Leccion::class,
            'comentable_id' => $lec2->id,
            'autor_nombre' => 'Alumno',
            'contenido' => 'Duda en L2',
            'estado_comentario_id' => EstadoComentarioEnum::APROBADO->value,
        ]);

        Livewire::actingAs($this->editor)
            ->test(GestionCursos::class)
            ->call('eliminarLeccion', $lec2->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('comentarios', ['id' => $comentarioHuerfano->id]);
        $this->assertSame(100, $inscripcion->fresh()->progreso_porcentaje);

        // 4. Categoría duplicada en ámbito distinto muestra error controlado (sin 500)
        CategoriaContenido::query()->create(['nombre' => 'Backend', 'slug' => 'backend', 'tipo' => 'blog', 'activa' => true]);

        Livewire::actingAs($this->editor)
            ->test(GestionCursos::class)
            ->set('nuevaCategoriaNombre', 'Backend')
            ->set('nuevaCategoriaTipo', 'cursos')
            ->call('crearCategoria')
            ->assertHasErrors(['nuevaCategoriaNombre']);
    }

    public function test_servicio_academia_no_redondea_progreso_incompleto_a_100_ni_emite_certificado_prematuro(): void
    {
        $curso = Curso::query()->create([
            'titulo' => 'Curso Extenso',
            'slug' => 'curso-extenso',
            'nivel_id' => NivelCursoEnum::AVANZADO->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);
        $modulo = ModuloCurso::query()->create(['curso_id' => $curso->id, 'titulo' => 'M1', 'orden' => 1]);

        $lecciones = [];
        for ($i = 1; $i <= 201; $i++) {
            $lecciones[] = Leccion::query()->create([
                'modulo_curso_id' => $modulo->id,
                'titulo' => "Leccion {$i}",
                'slug' => "leccion-{$i}",
                'orden' => $i,
                'publicada' => true,
            ]);
        }

        $servicio = app(ServicioAcademia::class);
        $inscripcion = $servicio->inscribir($this->estudiante, $curso);

        // Insertar 199 completadas y completar la #200 vía servicio -> 200/201 = 99.50% -> DEBE quedar en 99% sin certificado
        $filas = [];
        for ($i = 0; $i < 199; $i++) {
            $filas[] = [
                'inscripcion_curso_id' => $inscripcion->id,
                'usuario_id' => $this->estudiante->id,
                'leccion_id' => $lecciones[$i]->id,
                'completada' => true,
                'completada_en' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        ProgresoLeccion::query()->insert($filas);

        $res200 = $servicio->alternarLeccionCompletada($this->estudiante, $curso, $lecciones[199]);
        $this->assertSame(99, $res200['inscripcion']->progreso_porcentaje);
        $this->assertNull($res200['inscripcion']->completado_en);
        $this->assertNull($res200['certificado']);
        $this->assertSame(0, Certificado::count());

        // Completar la #201 -> 201/201 -> 100% y certificado emitido
        $res201 = $servicio->alternarLeccionCompletada($this->estudiante, $curso, $lecciones[200]);
        $this->assertSame(100, $res201['inscripcion']->progreso_porcentaje);
        $this->assertNotNull($res201['inscripcion']->completado_en);
        $this->assertNotNull($res201['certificado']);
        $this->assertSame(1, Certificado::count());
    }

    public function test_servicio_academia_sincroniza_toc_y_anclas_con_codigo_inline_e_indentacion(): void
    {
        $academia = new ServicioAcademia;
        $sanitizador = new ServicioSanitizadorHtml;

        $md = <<<'MD'
## Uso de `app_env` y `db_host`

    ## Esto es bloque de codigo indentado 4 espacios

### Parámetro `user_id`
MD;

        $toc = $academia->extraerTablaContenidos($md);
        $this->assertCount(2, $toc);
        $this->assertSame('uso-de-app-env-y-db-host', $toc[0]['ancla']);
        $this->assertSame('parametro-user-id', $toc[1]['ancla']);

        $html = $academia->agregarAnclasEncabezados($sanitizador->markdownSeguro($md));
        $this->assertStringContainsString('id="uso-de-app-env-y-db-host"', $html);
        $this->assertStringContainsString('id="parametro-user-id"', $html);
    }

    public function test_permiso_cursos_estudiar_revocado_bloquea_inscripcion_y_aula_virtual(): void
    {
        $curso = Curso::query()->create([
            'titulo' => 'Curso Permiso RBAC',
            'slug' => 'curso-permiso-rbac',
            'nivel_id' => NivelCursoEnum::PRINCIPIANTE->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);

        // Revocar cursos.estudiar al estudiante
        $this->estudiante->revocarPermisoDirecto('cursos.estudiar');

        $this->actingAs($this->estudiante)
            ->post(route('cursos.inscribir', ['slug' => $curso->slug]))
            ->assertForbidden();

        Livewire::actingAs($this->estudiante)
            ->test(AulaVirtual::class, ['curso' => $curso->slug])
            ->assertForbidden();
    }

    public function test_caja_comentarios_impide_suplantacion_y_bloquea_recurso_borrador_o_privado(): void
    {
        $articuloPublico = Articulo::query()->create([
            'titulo' => 'Artículo Público',
            'slug' => 'articulo-publico-audit',
            'extracto' => 'Extracto de prueba pública.',
            'contenido_markdown' => '## Contenido público',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
        ]);

        // Usuario autenticado intenta suplantar nombre de otro usuario
        Livewire::actingAs($this->estudiante)
            ->test(CajaComentarios::class, ['tipoModelo' => Articulo::class, 'modeloId' => $articuloPublico->id])
            ->set('autor_nombre', 'Super Administrador Falso')
            ->set('autor_correo', 'fake@admin.local')
            ->set('contenido', 'Intento de suplantación controlada.')
            ->call('publicarComentario')
            ->assertHasNoErrors();

        $comentario = Comentario::where('comentable_id', $articuloPublico->id)->firstOrFail();
        $this->assertSame('Estudiante Real', $comentario->autor_nombre);
        $this->assertSame('est@audit.local', $comentario->autor_correo);

        // Eliminar artículo desde GestionBlog también limpia comentarios polimórficos
        Livewire::actingAs($this->editor)
            ->test(GestionBlog::class)
            ->call('eliminarArticulo', $articuloPublico->id);
        $this->assertDatabaseMissing('comentarios', ['id' => $comentario->id]);

        // Cerrar sesión del editor para verificar bloqueo real a invitados y estudiantes
        auth()->logout();

        // Artículo en borrador bloquea CajaComentarios para invitado (404)
        $articuloBorrador = Articulo::query()->create([
            'titulo' => 'Artículo Borrador',
            'slug' => 'articulo-borrador-audit',
            'extracto' => 'Extracto borrador.',
            'contenido_markdown' => '## Privado',
            'estado_id' => EstadoPublicacionEnum::BORRADOR->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
        ]);

        Livewire::test(CajaComentarios::class, ['tipoModelo' => Articulo::class, 'modeloId' => $articuloBorrador->id])
            ->assertNotFound();

        // Artículo privado bloquea CajaComentarios para estudiante (403)
        $articuloPrivado = Articulo::query()->create([
            'titulo' => 'Artículo Privado',
            'slug' => 'articulo-privado-audit',
            'extracto' => 'Extracto privado.',
            'contenido_markdown' => '## Solo editorial',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PRIVADA->value,
        ]);

        Livewire::actingAs($this->estudiante)
            ->test(CajaComentarios::class, ['tipoModelo' => Articulo::class, 'modeloId' => $articuloPrivado->id])
            ->assertForbidden();
    }

    public function test_bloques_cms_soportan_rutas_relativas_en_hero_galeria_descarga_y_h1_en_landing(): void
    {
        $pagina = Pagina::query()->create([
            'titulo' => 'Landing Relativa',
            'slug' => 'landing-relativa',
            'ruta_completa' => 'landing-relativa',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'plantilla' => 'landing',
            'publicado_en' => now(),
        ]);

        BloquePagina::query()->create([
            'pagina_id' => $pagina->id,
            'tipo_bloque_id' => TipoBloquePaginaEnum::HERO->value,
            'titulo' => 'Hero',
            'orden' => 1,
            'visible' => true,
            'contenido_json' => [
                'titulo' => 'Hero Principal H1',
                'imagen_url' => '/storage/media/hero.png',
            ],
        ]);
        BloquePagina::query()->create([
            'pagina_id' => $pagina->id,
            'tipo_bloque_id' => TipoBloquePaginaEnum::DESCARGA_PROGRAMA->value,
            'titulo' => 'Descarga',
            'orden' => 2,
            'visible' => true,
            'contenido_json' => [
                'nombre_programa' => 'Suite Pro',
                'boton_texto' => 'Ir a descargas',
                'url_descarga' => '/programas',
            ],
        ]);
        BloquePagina::query()->create([
            'pagina_id' => $pagina->id,
            'tipo_bloque_id' => TipoBloquePaginaEnum::GALERIA->value,
            'titulo' => 'Capturas',
            'orden' => 3,
            'visible' => true,
            'contenido_json' => [
                'imagenes' => [
                    ['url' => '/storage/media/cap1.png', 'leyenda' => 'Captura 1'],
                ],
            ],
        ]);

        $resp = $this->get('/landing-relativa');
        $resp->assertOk();
        $resp->assertSee('<h1', false);
        $resp->assertSee('Hero Principal H1');
        $resp->assertSee('/storage/media/hero.png');
        $resp->assertSee('Ir a descargas');
        $resp->assertSee('/storage/media/cap1.png');

        // EditorPagina maneja payloads no escalares sin crash 500 y rechaza # en imagen_url
        $heroBloque = BloquePagina::where('pagina_id', $pagina->id)->orderBy('orden')->firstOrFail();
        Livewire::actingAs($this->editor)
            ->test(EditorPagina::class, ['pagina' => $pagina])
            ->call('editarBloque', $heroBloque->id)
            ->set('bloqueContenido.imagen_url', '#invalido')
            ->set('bloqueContenido.titulo', ['array_malicioso'])
            ->call('guardarBloque')
            ->assertHasNoErrors();

        $this->assertSame('', $heroBloque->fresh()->contenido_json['imagen_url']);
        $this->assertSame('', $heroBloque->fresh()->contenido_json['titulo']);
    }

    public function test_pagina_inicio_y_mostrar_en_menu_funcionan_en_portada_y_navbar_y_og_es_absoluto(): void
    {
        ConfiguracionSitio::obtener()->update(['seo_imagen_og' => 'marca/og-portada.png']);

        $paginaMenu = Pagina::query()->create([
            'titulo' => 'Acerca de Nosotros',
            'slug' => 'acerca-nosotros',
            'ruta_completa' => 'acerca-nosotros',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'mostrar_en_menu' => true,
            'publicado_en' => now(),
        ]);

        // Sin página de inicio marcada, / muestra la portada híbrida y el menú incluye "Acerca de Nosotros"
        $respNormal = $this->get(route('inicio'));
        $respNormal->assertOk();
        $respNormal->assertSee('Acerca de Nosotros');
        $respNormal->assertSee('property="og:image" content="http', false);

        // Marcar una página CMS como es_pagina_inicio = true hace que / la renderice
        $paginaHome = Pagina::query()->create([
            'titulo' => 'Portada CMS Personalizada',
            'slug' => 'portada-cms-custom',
            'ruta_completa' => 'portada-cms-custom',
            'imagen_portada' => '/storage/media/home-og.png',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'es_pagina_inicio' => true,
            'publicado_en' => now(),
        ]);

        $respCustom = $this->get(route('inicio'));
        $respCustom->assertOk();
        $respCustom->assertSee('Portada CMS Personalizada');
        $respCustom->assertSee('property="og:image" content="'.url('/storage/media/home-og.png').'"', false);
        $this->assertNotNull($paginaMenu->id);
        $this->assertNotNull($paginaHome->id);
    }

    public function test_produccion_seeder_exige_credenciales_env_en_entorno_produccion(): void
    {
        $envPrevio = $this->app['env'];
        $emailPrevio = config('auth.seed_superadmin.email');
        $passPrevio = config('auth.seed_superadmin.password');

        try {
            $this->app['env'] = 'production';
            config([
                'auth.seed_superadmin.email' => '',
                'auth.seed_superadmin.password' => '',
            ]);

            $this->expectException(RuntimeException::class);
            (new ProduccionSeeder)->run();
        } finally {
            $this->app['env'] = $envPrevio;
            config([
                'auth.seed_superadmin.email' => $emailPrevio,
                'auth.seed_superadmin.password' => $passPrevio,
            ]);
        }
    }

    public function test_visibilidad_editorial_suspendido_comodines_like_y_conteos_publicos(): void
    {
        // 1. Editorial suspendido NO ve lecciones borrador en ficha del curso
        $curso = Curso::query()->create([
            'titulo' => 'Curso Con Borrador',
            'slug' => 'curso-con-borrador',
            'nivel_id' => NivelCursoEnum::PRINCIPIANTE->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);
        $modulo = ModuloCurso::query()->create(['curso_id' => $curso->id, 'titulo' => 'M1', 'orden' => 1]);
        Leccion::query()->create([
            'modulo_curso_id' => $modulo->id,
            'titulo' => 'Leccion Secreta Borrador',
            'slug' => 'secreta-borrador',
            'orden' => 1,
            'publicada' => false,
        ]);

        $this->editor->update(['activo' => false]);
        $this->actingAs($this->editor->fresh())
            ->get(route('cursos.mostrar', ['slug' => $curso->slug]))
            ->assertOk()
            ->assertDontSee('Leccion Secreta Borrador');

        // 2. Buscador escapa comodín % para no devolver registros no coincidentes
        $this->get(route('buscar', ['q' => '%%%']))
            ->assertOk()
            ->assertDontSee('Curso Con Borrador');

        // 3. Carpeta en portada cuenta solo páginas publicadas y públicas (no borradores ni privadas)
        $carpeta = Carpeta::query()->create([
            'nombre' => 'Guías Públicas',
            'slug' => 'guias-publicas',
            'ruta_completa' => 'guias-publicas',
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'mostrar_en_portada' => true,
            'activa' => true,
        ]);
        Pagina::query()->create([
            'carpeta_id' => $carpeta->id,
            'titulo' => 'Página Pública Visible',
            'slug' => 'pub-visible',
            'ruta_completa' => 'guias-publicas/pub-visible',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
        ]);
        Pagina::query()->create([
            'carpeta_id' => $carpeta->id,
            'titulo' => 'Página Borrador Oculta',
            'slug' => 'borr-oculta',
            'ruta_completa' => 'guias-publicas/borr-oculta',
            'estado_id' => EstadoPublicacionEnum::BORRADOR->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
        ]);
        Pagina::query()->create([
            'carpeta_id' => $carpeta->id,
            'titulo' => 'Página Privada Oculta',
            'slug' => 'priv-oculta',
            'ruta_completa' => 'guias-publicas/priv-oculta',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PRIVADA->value,
        ]);

        $this->get(route('inicio'))
            ->assertOk()
            ->assertSee('1 páginas')
            ->assertDontSee('3 páginas');
    }
}
