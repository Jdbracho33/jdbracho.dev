<?php

namespace Tests\Feature;

use App\Enums\EstadoPublicacionEnum;
use App\Livewire\Admin\GestionPortafolio;
use App\Models\ProyectoPortafolio;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisosBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class PortafolioYServiciosTest extends TestCase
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

    public function test_editor_crea_proyecto_y_servicio_visibles_en_portafolio_publico(): void
    {
        Livewire::actingAs($this->editor)
            ->test(GestionPortafolio::class)
            ->call('abrirModalCrearProyecto')
            ->set('proyecto_titulo', 'Sistema Clínico Web')
            ->set('proyecto_slug', 'sistema-clinico-web')
            ->set('proyecto_categoria', 'Salud')
            ->set('proyecto_resumen', 'Plataforma de historias médicas electrónicas y citas en tiempo real.')
            ->set('proyecto_descripcion_markdown', '## Resultados\nReducción de tiempos de atención en 45%.')
            ->set('proyecto_tecnologias_texto', 'Laravel 12, Livewire 3, MySQL')
            ->set('proyecto_estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->set('proyecto_destacado', true)
            ->call('guardarProyecto')
            ->assertHasNoErrors()
            ->call('cambiarPestana', 'servicios')
            ->call('abrirModalCrearServicio')
            ->set('servicio_nombre', 'Consultoría Cloud & DevOps')
            ->set('servicio_slug', 'consultoria-cloud-devops')
            ->set('servicio_descripcion_corta', 'Automatización CI/CD y optimización de servidores Linux.')
            ->set('servicio_precio_desde_usd', '400')
            ->call('guardarServicio')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('proyectos_portafolio', ['slug' => 'sistema-clinico-web']);
        $this->assertDatabaseHas('servicios_agencia', ['slug' => 'consultoria-cloud-devops']);

        $this->get(route('portafolio.index'))
            ->assertOk()
            ->assertSee('Sistema Clínico Web')
            ->assertSee('Consultoría Cloud & DevOps');

        $this->get(route('portafolio.mostrar', ['slug' => 'sistema-clinico-web']))
            ->assertOk()
            ->assertSee('Sistema Clínico Web')
            ->assertSee('Resultados');
    }

    public function test_proyecto_en_borrador_devuelve_404_a_invitados(): void
    {
        ProyectoPortafolio::query()->create([
            'titulo' => 'Proyecto Borrador',
            'slug' => 'proyecto-borrador',
            'categoria' => 'Web',
            'resumen' => 'Aún en redacción interna.',
            'estado_id' => EstadoPublicacionEnum::BORRADOR->value,
        ]);

        $this->get(route('portafolio.mostrar', ['slug' => 'proyecto-borrador']))->assertNotFound();
        $this->actingAs($this->editor)->get(route('portafolio.mostrar', ['slug' => 'proyecto-borrador']))->assertOk();
    }

    public function test_propiedades_locked_en_gestion_portafolio_estan_protegidas(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($this->editor)
            ->test(GestionPortafolio::class)
            ->set('proyectoIdEdicion', 55);
    }
}
