<?php

namespace Tests\Feature;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\TipoPublicacionCanalEnum;
use App\Livewire\Admin\GestionCanal;
use App\Livewire\Publico\GaleriaCanal;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisosBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CanalYComunidadTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $editor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosBaseSeeder::class);

        $rolEditor = Rol::where('clave', Rol::CLAVE_EDITOR_INSTRUCTOR)->firstOrFail();
        $this->editor = Usuario::factory()->create();
        $this->editor->roles()->attach($rolEditor->id);
    }

    public function test_publicacion_y_filtrado_de_contenido_en_el_canal(): void
    {
        Livewire::actingAs($this->editor)
            ->test(GestionCanal::class)
            ->call('abrirModalCrear')
            ->set('titulo', 'Directo: Arquitectura Modular Laravel 12')
            ->set('tipo_publicacion_id', TipoPublicacionCanalEnum::DIRECTO->value)
            ->set('resumen', 'Sesión en vivo respondiendo preguntas de arquitectura y despliegues.')
            ->set('url_video', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ')
            ->set('duracion_texto', '55:00')
            ->set('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->call('guardar')
            ->assertHasNoErrors();

        Livewire::test(GaleriaCanal::class)
            ->assertSee('Directo: Arquitectura Modular Laravel 12')
            ->call('filtrarTipo', (string) TipoPublicacionCanalEnum::ANUNCIO->value)
            ->assertDontSee('Directo: Arquitectura Modular Laravel 12')
            ->call('filtrarTipo', (string) TipoPublicacionCanalEnum::DIRECTO->value)
            ->assertSee('Directo: Arquitectura Modular Laravel 12');
    }
}
