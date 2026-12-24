<?php

namespace Tests\Feature;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\NivelCursoEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\TipoBloquePaginaEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Livewire\Academia\AulaVirtual;
use App\Livewire\Admin\GestionPortafolio;
use App\Models\BloquePagina;
use App\Models\Curso;
use App\Models\Leccion;
use App\Models\ModuloCurso;
use App\Models\Programa;
use App\Models\Rol;
use App\Models\ServicioAgencia;
use App\Models\Usuario;
use App\Models\VersionPrograma;
use App\Services\ServicioCarpetas;
use App\Services\ServicioPaginas;
use Database\Seeders\PermisosBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuditoriaLote3UiYVisibilidadTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $editor;

    private Usuario $estudiante;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosBaseSeeder::class);

        $rolEditor = Rol::where('clave', Rol::CLAVE_EDITOR_INSTRUCTOR)->firstOrFail();
        $this->editor = Usuario::factory()->create();
        $this->editor->roles()->attach($rolEditor->id);

        $rolEst = Rol::where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->firstOrFail();
        $this->estudiante = Usuario::factory()->create();
        $this->estudiante->roles()->attach($rolEst->id);
    }

    public function test_menu_publico_no_filtra_carpetas_privadas_con_mostrar_en_menu(): void
    {
        $servicioCarpetas = app(ServicioCarpetas::class);

        $servicioCarpetas->crear([
            'nombre' => 'Guias Publicas Menu',
            'slug' => 'guias-publicas-menu',
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'mostrar_en_menu' => true,
            'activa' => true,
        ], $this->editor);

        $servicioCarpetas->crear([
            'nombre' => 'Carpeta Privada Menu',
            'slug' => 'carpeta-privada-menu',
            'visibilidad_id' => VisibilidadContenidoEnum::PRIVADA->value,
            'mostrar_en_menu' => true,
            'activa' => true,
        ], $this->editor);

        // Visitante y estudiante solo ven la carpeta pública en el menú
        $this->get(route('inicio'))
            ->assertOk()
            ->assertSee('Guias Publicas Menu')
            ->assertDontSee('Carpeta Privada Menu');

        $this->actingAs($this->estudiante)
            ->get(route('inicio'))
            ->assertOk()
            ->assertSee('Guias Publicas Menu')
            ->assertDontSee('Carpeta Privada Menu');

        // Editor sí ve ambas carpetas en el menú
        $this->actingAs($this->editor)
            ->get(route('inicio'))
            ->assertOk()
            ->assertSee('Guias Publicas Menu')
            ->assertSee('Carpeta Privada Menu');
    }

    public function test_bloques_cms_sanitizan_urls_peligrosas_y_soportan_youtube_shorts(): void
    {
        $pagina = app(ServicioPaginas::class)->crear([
            'titulo' => 'Pagina Bloques Defensa',
            'slug' => 'pagina-bloques-defensa',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
        ], $this->editor);

        BloquePagina::query()->create([
            'pagina_id' => $pagina->id,
            'tipo_bloque_id' => TipoBloquePaginaEnum::VIDEO->value,
            'titulo' => 'Short Demostracion',
            'orden' => 1,
            'visible' => true,
            'contenido_json' => [
                'url' => 'https://www.youtube.com/shorts/dQw4w9WgXcQ?feature=share',
                'descripcion' => 'Video corto técnico',
            ],
        ]);

        BloquePagina::query()->create([
            'pagina_id' => $pagina->id,
            'tipo_bloque_id' => TipoBloquePaginaEnum::VIDEO->value,
            'titulo' => 'Video Inseguro',
            'orden' => 2,
            'visible' => true,
            'contenido_json' => [
                'url' => 'javascript:alert(1)',
            ],
        ]);

        BloquePagina::query()->create([
            'pagina_id' => $pagina->id,
            'tipo_bloque_id' => TipoBloquePaginaEnum::CTA_CONTACTO->value,
            'titulo' => 'CTA Inseguro',
            'orden' => 3,
            'visible' => true,
            'contenido_json' => [
                'titulo' => 'Contacto',
                'boton_texto' => 'No renderizar',
                'boton_url' => 'javascript:alert(2)',
            ],
        ]);

        $this->get('/'.$pagina->ruta_completa)
            ->assertOk()
            ->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertDontSee('javascript:alert(1)', false)
            ->assertDontSee('javascript:alert(2)', false)
            ->assertDontSee('No renderizar');
    }

    public function test_lecciones_no_publicadas_se_ocultan_en_temario_publico_y_sidebar_del_aula(): void
    {
        $curso = Curso::query()->create([
            'titulo' => 'Curso Temario Limpio',
            'slug' => 'curso-temario-limpio',
            'nivel_id' => NivelCursoEnum::PRINCIPIANTE->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);

        $modulo = ModuloCurso::query()->create([
            'curso_id' => $curso->id,
            'titulo' => 'Módulo 1',
            'orden' => 1,
        ]);

        Leccion::query()->create([
            'modulo_curso_id' => $modulo->id,
            'titulo' => 'Leccion Publica Uno',
            'slug' => 'leccion-publica-uno',
            'orden' => 1,
            'publicada' => true,
        ]);

        Leccion::query()->create([
            'modulo_curso_id' => $modulo->id,
            'titulo' => 'Leccion Borrador Secreta',
            'slug' => 'leccion-borrador-secreta',
            'orden' => 2,
            'publicada' => false,
        ]);

        $this->get(route('cursos.mostrar', ['slug' => $curso->slug]))
            ->assertOk()
            ->assertSee('Leccion Publica Uno')
            ->assertDontSee('Leccion Borrador Secreta');

        Livewire::actingAs($this->estudiante)
            ->test(AulaVirtual::class, ['curso' => $curso->slug])
            ->assertSee('Leccion Publica Uno')
            ->assertDontSee('Leccion Borrador Secreta');
    }

    public function test_gestion_portafolio_muestra_paginacion_en_pestana_servicios_y_programa_dirige_a_licencia(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            ServicioAgencia::query()->create([
                'nombre' => "Servicio Agencia {$i}",
                'slug' => "servicio-agencia-{$i}",
                'descripcion_corta' => "Descripción de servicio {$i}.",
                'orden' => $i,
                'activo' => true,
            ]);
        }

        Livewire::actingAs($this->editor)
            ->test(GestionPortafolio::class)
            ->call('cambiarPestana', 'servicios')
            ->assertSee('Servicio Agencia 1')
            ->assertDontSee('Servicio Agencia 12')
            ->assertSee('pag_servicios', false);

        $programaComercial = Programa::query()->create([
            'nombre' => 'ERP Comercial Prueba',
            'slug' => 'erp-comercial-prueba',
            'resumen' => 'Software empresarial con licencia.',
            'tipo_acceso_id' => TipoAccesoEnum::PAGO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'precio_usd' => 199.00,
        ]);

        VersionPrograma::query()->create([
            'programa_id' => $programaComercial->id,
            'numero_version' => 'v1.0.0',
            'url_externa' => 'https://example.com/erp-v1.zip',
            'es_actual' => true,
            'publicado_en' => now(),
        ]);

        // Usuario autenticado sin permiso de descarga premium apunta al ancla #solicitar-licencia (no al login)
        $usuarioSinLicencia = Usuario::factory()->create();
        $this->actingAs($usuarioSinLicencia)
            ->get(route('programas.mostrar', ['slug' => $programaComercial->slug]))
            ->assertOk()
            ->assertSee('href="#solicitar-licencia"', false);

        // Invitado sin sesión ve enlace hacia login
        auth()->logout();
        $this->get(route('programas.mostrar', ['slug' => $programaComercial->slug]))
            ->assertOk()
            ->assertSee(route('login'), false);

        // Páginas de error soportan modo oscuro
        $this->get('/ruta-que-no-existe-lote3')
            ->assertNotFound()
            ->assertSee('plataforma_tema', false);
    }
}
