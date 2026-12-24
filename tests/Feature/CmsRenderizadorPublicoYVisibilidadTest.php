<?php

namespace Tests\Feature;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\TipoBloquePaginaEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ServicioCarpetas;
use App\Services\ServicioPaginas;
use Database\Seeders\PermisosBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsRenderizadorPublicoYVisibilidadTest extends TestCase
{
    use RefreshDatabase;

    private ServicioCarpetas $servicioCarpetas;

    private ServicioPaginas $servicioPaginas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosBaseSeeder::class);
        $this->servicioCarpetas = app(ServicioCarpetas::class);
        $this->servicioPaginas = app(ServicioPaginas::class);
    }

    public function test_renderiza_indice_de_carpeta_y_pagina_contando_una_sola_vista_por_sesion(): void
    {
        $carpeta = $this->servicioCarpetas->crear([
            'nombre' => 'Manuales Técnicos',
            'slug' => 'manuales-tecnicos',
            'mostrar_en_menu' => true,
        ]);

        $pagina = $this->servicioPaginas->crear([
            'carpeta_id' => $carpeta->id,
            'titulo' => 'Guía de Despliegue',
            'slug' => 'guia-despliegue',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'plantilla' => 'documentacion',
        ]);

        $this->servicioPaginas->agregarBloque($pagina, TipoBloquePaginaEnum::TEXTO_MARKDOWN, 'Intro', [
            'markdown' => '## Paso 1\nInstala dependencias <script>alert(1)</script>',
        ]);

        // Índice de carpeta
        $this->get('/manuales-tecnicos')
            ->assertOk()
            ->assertSee('Manuales Técnicos')
            ->assertSee('Guía de Despliegue');

        // Primera visita incrementa vistas a 1
        $this->get('/manuales-tecnicos/guia-despliegue')
            ->assertOk()
            ->assertSee('Guía de Despliegue')
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->assertSame(1, $pagina->fresh()->vistas);

        // Recarga en la misma sesión NO duplica el contador de vistas
        $this->get('/manuales-tecnicos/guia-despliegue')->assertOk();
        $this->assertSame(1, $pagina->fresh()->vistas);

        // Buscador global encuentra la página publicada
        $this->get(route('buscar', ['q' => 'Despliegue']))
            ->assertOk()
            ->assertSee('Guía de Despliegue');
    }

    public function test_control_de_visibilidad_por_sesion_y_rol_en_paginas_y_borradores(): void
    {
        $carpeta = $this->servicioCarpetas->crear(['nombre' => 'Privados', 'slug' => 'privados']);

        $paginaRegistrados = $this->servicioPaginas->crear([
            'carpeta_id' => $carpeta->id,
            'titulo' => 'Solo Registrados',
            'slug' => 'solo-registrados',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::SOLO_REGISTRADOS->value,
        ]);

        $paginaPrivada = $this->servicioPaginas->crear([
            'carpeta_id' => $carpeta->id,
            'titulo' => 'Documento Interno',
            'slug' => 'interno',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PRIVADA->value,
        ]);

        $paginaBorrador = $this->servicioPaginas->crear([
            'carpeta_id' => $carpeta->id,
            'titulo' => 'Borrador Secreto',
            'slug' => 'borrador-secreto',
            'estado_id' => EstadoPublicacionEnum::BORRADOR->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
        ]);

        $rolEstudiante = Rol::where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->firstOrFail();
        $estudiante = Usuario::factory()->create();
        $estudiante->roles()->attach($rolEstudiante->id);

        $rolEditor = Rol::where('clave', Rol::CLAVE_EDITOR_INSTRUCTOR)->firstOrFail();
        $editor = Usuario::factory()->create();
        $editor->roles()->attach($rolEditor->id);

        // Invitado -> redirige a login en SOLO_REGISTRADOS y PRIVADA; 404 en BORRADOR
        $this->get('/'.$paginaRegistrados->ruta_completa)->assertRedirect(route('login'));
        $this->get('/'.$paginaPrivada->ruta_completa)->assertRedirect(route('login'));
        $this->get('/'.$paginaBorrador->ruta_completa)->assertNotFound();

        // Estudiante -> puede ver SOLO_REGISTRADOS, 403 en PRIVADA, 404 en BORRADOR
        $this->actingAs($estudiante)->get('/'.$paginaRegistrados->ruta_completa)->assertOk();
        $this->actingAs($estudiante)->get('/'.$paginaPrivada->ruta_completa)->assertForbidden();
        $this->actingAs($estudiante)->get('/'.$paginaBorrador->ruta_completa)->assertNotFound();

        // Editor -> puede ver PRIVADA y previsualizar BORRADOR
        $this->actingAs($editor)->get('/'.$paginaPrivada->ruta_completa)->assertOk();
        $this->actingAs($editor)->get('/'.$paginaBorrador->ruta_completa)->assertOk();
    }
}
