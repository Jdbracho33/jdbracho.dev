<?php

namespace Tests\Feature;

use App\Enums\EstadoComentarioEnum;
use App\Enums\EstadoPublicacionEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Livewire\Admin\GestionBlog;
use App\Livewire\Publico\CajaComentarios;
use App\Livewire\Publico\ListaBlog;
use App\Models\Articulo;
use App\Models\Comentario;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisosBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BlogTecnicoYComentariosTest extends TestCase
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

    public function test_publicacion_de_articulo_busqueda_lectura_y_moderacion_de_comentarios(): void
    {
        Livewire::actingAs($this->editor)
            ->test(GestionBlog::class)
            ->call('abrirModalCrear')
            ->set('titulo', 'Optimización SQL en Laravel 12')
            ->set('slug', 'optimizacion-sql-laravel-12')
            ->set('extracto', 'Aprende a crear índices compuestos y evitar consultas N+1.')
            ->set('contenido_markdown', "## Índices Compuestos\n\nEjemplo de código.\n\n### Verificación\n\nUsa EXPLAIN.")
            ->set('etiquetas_texto', 'Laravel 12, MySQL')
            ->set('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->set('visibilidad_id', VisibilidadContenidoEnum::PUBLICA->value)
            ->call('guardarArticulo')
            ->assertHasNoErrors();

        $articulo = Articulo::where('slug', 'optimizacion-sql-laravel-12')->with('etiquetas')->firstOrFail();
        $this->assertCount(2, $articulo->etiquetas);
        $this->assertGreaterThanOrEqual(1, $articulo->tiempo_lectura_min);

        // Buscador reactivo del blog
        Livewire::test(ListaBlog::class)
            ->set('busqueda', 'Optimización SQL')
            ->assertSee('Optimización SQL en Laravel 12');

        // Lectura pública cuenta 1 sola vista por sesión y muestra TOC
        $this->get(route('blog.mostrar', ['slug' => $articulo->slug]))
            ->assertOk()
            ->assertSee('Optimización SQL en Laravel 12')
            ->assertSee('Índices Compuestos');
        $this->get(route('blog.mostrar', ['slug' => $articulo->slug]))->assertOk();
        $this->assertSame(1, $articulo->fresh()->vistas);

        // Visitante anónimo comenta -> aprobado automáticamente por defecto (preferencia del administrador)
        auth()->logout();
        Livewire::test(CajaComentarios::class, ['tipoModelo' => Articulo::class, 'modeloId' => $articulo->id])
            ->set('autor_nombre', 'Visitante Curioso')
            ->set('contenido', '¿Sirve también para PostgreSQL?')
            ->call('publicarComentario')
            ->assertHasNoErrors();

        $comentario = Comentario::where('autor_nombre', 'Visitante Curioso')->firstOrFail();
        $this->assertSame(EstadoComentarioEnum::APROBADO, $comentario->estado_comentario_id);

        // Editor puede desactivar (ocultar) y volver a aprobar un comentario desde /admin/blog
        Livewire::actingAs($this->editor)
            ->test(GestionBlog::class)
            ->call('moderarComentario', $comentario->id, EstadoComentarioEnum::RECHAZADO->value);
        $this->assertSame(EstadoComentarioEnum::RECHAZADO, $comentario->fresh()->estado_comentario_id);

        Livewire::actingAs($this->editor)
            ->test(GestionBlog::class)
            ->call('moderarComentario', $comentario->id, EstadoComentarioEnum::APROBADO->value);
        $this->assertSame(EstadoComentarioEnum::APROBADO, $comentario->fresh()->estado_comentario_id);
    }
}
