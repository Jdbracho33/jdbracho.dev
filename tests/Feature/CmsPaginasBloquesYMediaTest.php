<?php

namespace Tests\Feature;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\TipoBloquePaginaEnum;
use App\Livewire\Admin\EditorPagina;
use App\Livewire\Admin\ExploradorCms;
use App\Models\ArchivoMedia;
use App\Models\BloquePagina;
use App\Models\Carpeta;
use App\Models\Pagina;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ServicioCarpetas;
use App\Services\ServicioPaginas;
use Database\Seeders\PermisosBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class CmsPaginasBloquesYMediaTest extends TestCase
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

    public function test_explorador_crea_carpeta_duplica_pagina_y_sube_archivo_media(): void
    {
        Storage::fake('public');

        Livewire::actingAs($this->editor)
            ->test(ExploradorCms::class)
            ->call('abrirModalCrearCarpeta')
            ->set('carpeta_nombre', 'Academia Docs')
            ->set('carpeta_slug', 'academia-docs')
            ->set('carpeta_mostrar_en_menu', true)
            ->call('guardarCarpeta')
            ->assertHasNoErrors();

        $carpeta = Carpeta::where('ruta_completa', 'academia-docs')->firstOrFail();

        $servicioPaginas = app(ServicioPaginas::class);
        $pagina = $servicioPaginas->crear([
            'carpeta_id' => $carpeta->id,
            'titulo' => 'Manual Inicial',
            'slug' => 'manual-inicial',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ], $this->editor);
        $servicioPaginas->agregarBloque($pagina, TipoBloquePaginaEnum::HERO, 'Portada');
        $servicioPaginas->agregarBloque($pagina, TipoBloquePaginaEnum::TEXTO_MARKDOWN, 'Contenido');

        Livewire::actingAs($this->editor)
            ->test(ExploradorCms::class)
            ->call('seleccionarCarpeta', $carpeta->id)
            ->call('duplicarPagina', $pagina->id)
            ->set('archivoSubida', UploadedFile::fake()->create('guia.pdf', 120, 'application/pdf'))
            ->set('media_alt_texto', 'Guía PDF')
            ->call('subirMedia')
            ->assertHasNoErrors();

        $copia = Pagina::where('slug', 'manual-inicial-copia')->withCount('bloques')->firstOrFail();
        $this->assertSame(EstadoPublicacionEnum::BORRADOR, $copia->estado_id);
        $this->assertSame(2, $copia->bloques_count);

        $media = ArchivoMedia::where('carpeta_id', $carpeta->id)->firstOrFail();
        Storage::disk('public')->assertExists($media->ruta);
    }

    public function test_editor_pagina_gestiona_bloques_y_sanitiza_html_seguro(): void
    {
        $carpeta = app(ServicioCarpetas::class)->crear(['nombre' => 'Taller', 'slug' => 'taller'], $this->editor);
        $pagina = app(ServicioPaginas::class)->crear([
            'carpeta_id' => $carpeta->id,
            'titulo' => 'Constructor Modular',
            'slug' => 'constructor-modular',
        ], $this->editor);

        Livewire::actingAs($this->editor)
            ->test(EditorPagina::class, ['pagina' => $pagina])
            ->set('tipoNuevoBloque', TipoBloquePaginaEnum::CODIGO->value)
            ->call('agregarBloque')
            ->set('tipoNuevoBloque', TipoBloquePaginaEnum::HTML_SEGURO->value)
            ->call('agregarBloque')
            ->set('bloqueTitulo', 'HTML Personalizado')
            ->set('bloqueContenido.html', '<p>Seguro</p><script>alert(1)</script>')
            ->call('guardarBloque')
            ->assertHasNoErrors();

        $bloqueHtml = BloquePagina::where('pagina_id', $pagina->id)
            ->where('tipo_bloque_id', TipoBloquePaginaEnum::HTML_SEGURO->value)
            ->firstOrFail();

        $this->assertStringContainsString('<p>Seguro</p>', $bloqueHtml->contenido_json['html']);
        $this->assertStringNotContainsString('<script', $bloqueHtml->contenido_json['html']);

        // Probar mover arriba y duplicar bloque
        Livewire::actingAs($this->editor)
            ->test(EditorPagina::class, ['pagina' => $pagina])
            ->call('moverBloque', $bloqueHtml->id, 'arriba')
            ->call('duplicarBloque', $bloqueHtml->id)
            ->call('alternarVisibilidadBloque', $bloqueHtml->id);

        $this->assertSame(3, BloquePagina::where('pagina_id', $pagina->id)->count());
        $this->assertFalse($bloqueHtml->fresh()->visible);
    }

    public function test_propiedades_locked_en_explorador_cms_no_pueden_alterarse(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($this->editor)
            ->test(ExploradorCms::class)
            ->set('carpetaActualId', 123);
    }
}
