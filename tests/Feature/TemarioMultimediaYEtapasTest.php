<?php

namespace Tests\Feature;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\NivelCursoEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\TipoContenidoLeccionEnum;
use App\Livewire\Academia\AulaVirtual;
use App\Livewire\Admin\GestionConfiguracionSitio;
use App\Livewire\Admin\GestionCursos;
use App\Models\Certificado;
use App\Models\ConfiguracionSitio;
use App\Models\Curso;
use App\Models\Leccion;
use App\Models\ModuloCurso;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ServicioSanitizadorHtml;
use Database\Seeders\PermisosBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TemarioMultimediaYEtapasTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $instructor;

    private Usuario $estudiante;

    private Curso $curso;

    private ModuloCurso $modulo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosBaseSeeder::class);

        $rolEditor = Rol::where('clave', Rol::CLAVE_EDITOR_INSTRUCTOR)->firstOrFail();
        $this->instructor = Usuario::factory()->create();
        $this->instructor->roles()->attach($rolEditor->id);

        $rolEst = Rol::where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->firstOrFail();
        $this->estudiante = Usuario::factory()->create();
        $this->estudiante->roles()->attach($rolEst->id);

        $this->curso = Curso::query()->create([
            'titulo' => 'Curso Temario Multimedia',
            'slug' => 'curso-temario-multimedia',
            'nivel_id' => NivelCursoEnum::INTERMEDIO->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'usuario_id' => $this->instructor->id,
        ]);

        $this->modulo = ModuloCurso::query()->create([
            'curso_id' => $this->curso->id,
            'titulo' => 'Módulo 1: Contenidos Enriquecidos',
            'orden' => 1,
        ]);
    }

    public function test_instructor_puede_subir_escrito_imagen_video_y_rechaza_svg(): void
    {
        Storage::fake('public');

        // 1. Subir Escrito (con carga de archivo .md)
        $archivoMd = UploadedFile::fake()->createWithContent('guia.md', "## Guía Técnica\nContenido importado.");

        Livewire::actingAs($this->instructor)
            ->test(GestionCursos::class)
            ->call('gestionarTemario', $this->curso->id)
            ->call('abrirModalLeccion', $this->modulo->id, TipoContenidoLeccionEnum::ESCRITO->value)
            ->set('leccion_titulo', 'Guía escrita de arquitectura')
            ->set('archivoEscritoLeccion', $archivoMd)
            ->assertSet('leccion_contenido_markdown', "## Guía Técnica\nContenido importado.")
            ->set('leccion_duracion_minutos', 10)
            ->call('guardarLeccion')
            ->assertHasNoErrors();

        $leccionEscrito = Leccion::where('titulo', 'Guía escrita de arquitectura')->firstOrFail();
        $this->assertSame(TipoContenidoLeccionEnum::ESCRITO, $leccionEscrito->tipoContenido());

        // 2. Subir Imagen (rechaza SVG XSS y acepta PNG)
        $svgMalicioso = UploadedFile::fake()->createWithContent(
            'mal.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
        );

        Livewire::actingAs($this->instructor)
            ->test(GestionCursos::class)
            ->call('gestionarTemario', $this->curso->id)
            ->call('abrirModalLeccion', $this->modulo->id, TipoContenidoLeccionEnum::IMAGEN->value)
            ->set('leccion_titulo', 'Diagrama bloqueado SVG')
            ->set('archivoImagenLeccion', $svgMalicioso)
            ->call('guardarLeccion')
            ->assertHasErrors(['archivoImagenLeccion']);

        $pngValido = UploadedFile::fake()->image('diagrama.png', 800, 600);

        Livewire::actingAs($this->instructor)
            ->test(GestionCursos::class)
            ->call('gestionarTemario', $this->curso->id)
            ->call('abrirModalLeccion', $this->modulo->id, TipoContenidoLeccionEnum::IMAGEN->value)
            ->set('leccion_titulo', 'Diagrama de arquitectura')
            ->set('archivoImagenLeccion', $pngValido)
            ->set('leccion_contenido_markdown', 'Explicación del diagrama.')
            ->set('leccion_duracion_minutos', 8)
            ->call('guardarLeccion')
            ->assertHasNoErrors();

        $leccionImagen = Leccion::where('titulo', 'Diagrama de arquitectura')->firstOrFail();
        $this->assertSame(TipoContenidoLeccionEnum::IMAGEN, $leccionImagen->tipoContenido());
        $this->assertNotNull($leccionImagen->ruta_imagen);
        Storage::disk('public')->assertExists($leccionImagen->ruta_imagen);

        // 3. Subir Video (archivo local MP4 + URL YouTube)
        $videoMp4 = UploadedFile::fake()->create('demo.mp4', 512, 'video/mp4');

        Livewire::actingAs($this->instructor)
            ->test(GestionCursos::class)
            ->call('gestionarTemario', $this->curso->id)
            ->call('abrirModalLeccion', $this->modulo->id, TipoContenidoLeccionEnum::VIDEO->value)
            ->set('leccion_titulo', 'Clase grabada en video')
            ->set('archivoVideoLeccion', $videoMp4)
            ->set('leccion_duracion_minutos', 22)
            ->call('guardarLeccion')
            ->assertHasNoErrors();

        $leccionVideo = Leccion::where('titulo', 'Clase grabada en video')->firstOrFail();
        $this->assertSame(TipoContenidoLeccionEnum::VIDEO, $leccionVideo->tipoContenido());
        $this->assertNotNull($leccionVideo->ruta_video);
        Storage::disk('public')->assertExists($leccionVideo->ruta_video);

        // Verificar que se renderizan en la ficha pública del curso con sus etiquetas
        $this->get(route('cursos.mostrar', ['slug' => $this->curso->slug]))
            ->assertOk()
            ->assertSee('Guía escrita de arquitectura')
            ->assertSee('Diagrama de arquitectura')
            ->assertSee('Clase grabada en video')
            ->assertSee('Escrito')
            ->assertSee('Imagen')
            ->assertSee('Video');
    }

    public function test_instructor_crea_reordena_edita_y_elimina_archivo_completo_por_etapas_y_se_muestra_en_aula(): void
    {
        Storage::fake('public');

        $imagenEtapa = UploadedFile::fake()->image('paso-visual.jpg', 640, 480);

        $componente = Livewire::actingAs($this->instructor)
            ->test(GestionCursos::class)
            ->call('gestionarTemario', $this->curso->id)
            ->call('abrirModalLeccion', $this->modulo->id, TipoContenidoLeccionEnum::ETAPAS->value)
            ->set('leccion_titulo', 'Taller Completo por Etapas')
            ->set('leccion_resumen', 'Combina teoría, diagrama y demostración en video.')
            ->set('leccion_duracion_minutos', 35)
            // Etapa 0 (precreada como 'vinculado')
            ->set('leccion_etapas.0.titulo', 'Fundamento + Diagrama')
            ->set('leccion_etapas.0.contenido', '### Paso inicial vinculado con imagen')
            ->set('leccion_etapas.0.imagen_leyenda', 'Esquema general del flujo')
            // Añadir Etapa 1 (video) y Etapa 2 (escrito)
            ->call('agregarEtapa', 'video')
            ->set('leccion_etapas.1.titulo', 'Video Demostrativo')
            ->set('leccion_etapas.1.video_url', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ')
            ->call('agregarEtapa', 'escrito')
            ->set('leccion_etapas.2.titulo', 'Conclusiones Finales')
            ->set('leccion_etapas.2.contenido', 'Resumen técnico final.');

        // Subir archivo de imagen a la etapa 0 usando su ID estable
        $etapasActuales = $componente->get('leccion_etapas');
        $etapa0Id = $etapasActuales[0]['id'];

        $componente
            ->set("archivosEtapaImagen.{$etapa0Id}", $imagenEtapa)
            // Reordenar: subir la etapa 2 a posición 1
            ->call('moverEtapa', 2, 'arriba')
            ->call('guardarLeccion')
            ->assertHasNoErrors();

        $leccion = Leccion::where('titulo', 'Taller Completo por Etapas')->firstOrFail();
        $this->assertSame(TipoContenidoLeccionEnum::ETAPAS, $leccion->tipoContenido());
        $this->assertCount(3, $leccion->etapas_json);
        $this->assertSame('Fundamento + Diagrama', $leccion->etapas_json[0]['titulo']);
        $this->assertSame('Conclusiones Finales', $leccion->etapas_json[1]['titulo']);
        $this->assertSame('Video Demostrativo', $leccion->etapas_json[2]['titulo']);
        $this->assertNotNull($leccion->etapas_json[0]['imagen']);
        Storage::disk('public')->assertExists($leccion->etapas_json[0]['imagen']);

        // Verificar visualización completa en AulaVirtual
        Livewire::actingAs($this->estudiante)
            ->test(AulaVirtual::class, ['curso' => $this->curso->slug])
            ->assertSee('Taller Completo por Etapas')
            ->assertSee('Archivo por etapas · 3 etapas')
            ->assertSee('Fundamento + Diagrama')
            ->assertSee('Conclusiones Finales')
            ->assertSee('Video Demostrativo')
            ->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertSee('Paso inicial vinculado con imagen');

        // Editar la lección para quitar 1 etapa y guardar
        Livewire::actingAs($this->instructor)
            ->test(GestionCursos::class)
            ->call('abrirModalEditarLeccion', $leccion->id)
            ->call('quitarEtapa', 1)
            ->call('guardarLeccion')
            ->assertHasNoErrors();

        $this->assertCount(2, $leccion->fresh()->etapas_json);

        // Eliminar la lección limpia la imagen subida del disco y recalcula duración del curso
        $rutaImagenGuardada = $leccion->etapas_json[0]['imagen'];
        Livewire::actingAs($this->instructor)
            ->test(GestionCursos::class)
            ->call('eliminarLeccion', $leccion->id);

        $this->assertDatabaseMissing('lecciones', ['id' => $leccion->id]);
        Storage::disk('public')->assertMissing($rutaImagenGuardada);
        $this->assertSame(0, $this->curso->fresh()->duracion_estimada_min);
    }

    public function test_temario_soporta_enlaces_y_multiples_plataformas_de_video_por_link(): void
    {
        // Validar embeds seguros de múltiples plataformas de video y rechazo de hosts falsificados
        $this->assertSame(
            'https://geo.dailymotion.com/player.html?video=x8abc12',
            ServicioSanitizadorHtml::urlVideoEmbed('https://www.dailymotion.com/video/x8abc12')
        );
        $this->assertSame(
            'https://www.loom.com/embed/0123456789abcdef0123456789abcdef',
            ServicioSanitizadorHtml::urlVideoEmbed('https://www.loom.com/share/0123456789abcdef0123456789abcdef')
        );
        $this->assertSame(
            'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz/preview',
            ServicioSanitizadorHtml::urlVideoEmbed('https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz/view')
        );
        $this->assertSame(
            'https://streamable.com/e/abc123',
            ServicioSanitizadorHtml::urlVideoEmbed('https://streamable.com/abc123')
        );
        $this->assertNull(ServicioSanitizadorHtml::urlVideoEmbed('https://evil-loom.com/share/0123456789abcdef0123456789abcdef'));

        // 1. Lección tipo VIDEO con enlace de Loom (embebido automáticamente)
        Livewire::actingAs($this->instructor)
            ->test(GestionCursos::class)
            ->call('gestionarTemario', $this->curso->id)
            ->call('abrirModalLeccion', $this->modulo->id, TipoContenidoLeccionEnum::VIDEO->value)
            ->set('leccion_titulo', 'Video explicativo en Loom')
            ->set('leccion_url_video', 'https://www.loom.com/share/0123456789abcdef0123456789abcdef')
            ->set('leccion_duracion_minutos', 9)
            ->call('guardarLeccion')
            ->assertHasNoErrors();

        // 2. Lección tipo VIDEO con enlace a otra página externa de videos (ej. TikTok)
        Livewire::actingAs($this->instructor)
            ->test(GestionCursos::class)
            ->call('gestionarTemario', $this->curso->id)
            ->call('abrirModalLeccion', $this->modulo->id, TipoContenidoLeccionEnum::VIDEO->value)
            ->set('leccion_titulo', 'Clip externo en otra plataforma')
            ->set('leccion_url_video', 'https://www.tiktok.com/@devstudio/video/7123456789012345678')
            ->set('leccion_duracion_minutos', 4)
            ->call('guardarLeccion')
            ->assertHasNoErrors();

        // 3. Lección tipo ENLACE / LINK directo
        Livewire::actingAs($this->instructor)
            ->test(GestionCursos::class)
            ->call('gestionarTemario', $this->curso->id)
            ->call('abrirModalLeccion', $this->modulo->id, TipoContenidoLeccionEnum::ENLACE->value)
            ->set('leccion_titulo', 'Documentación Oficial Laravel')
            ->set('leccion_enlace_url', 'https://laravel.com/docs/12.x')
            ->set('leccion_enlace_titulo', 'Abrir documentación oficial')
            ->set('leccion_duracion_minutos', 10)
            ->call('guardarLeccion')
            ->assertHasNoErrors();

        $leccionLoom = Leccion::where('titulo', 'Video explicativo en Loom')->firstOrFail();
        $leccionExterna = Leccion::where('titulo', 'Clip externo en otra plataforma')->firstOrFail();
        $leccionEnlace = Leccion::where('titulo', 'Documentación Oficial Laravel')->firstOrFail();

        $this->assertSame(TipoContenidoLeccionEnum::ENLACE, $leccionEnlace->tipoContenido());

        Livewire::actingAs($this->estudiante)
            ->test(AulaVirtual::class, ['curso' => $this->curso->slug])
            ->call('seleccionarLeccion', $leccionLoom->id)
            ->assertSee('https://www.loom.com/embed/0123456789abcdef0123456789abcdef', false)
            ->call('seleccionarLeccion', $leccionExterna->id)
            ->assertSee('Ver video en www.tiktok.com', false)
            ->call('seleccionarLeccion', $leccionEnlace->id)
            ->assertSee('Abrir documentación oficial')
            ->assertSee('https://laravel.com/docs/12.x', false);
    }

    public function test_super_administrador_ve_vista_previa_de_certificados_y_puede_subir_logo_y_favicon(): void
    {
        Storage::fake('public');

        $rolSuper = Rol::where('clave', Rol::CLAVE_SUPER_ADMIN)->firstOrFail();
        $superAdmin = Usuario::factory()->create(['nombre' => 'Super Admin QA']);
        $superAdmin->roles()->attach($rolSuper->id);

        // 1. Subir logo de la página y favicon de pestaña del navegador
        $logoPng = UploadedFile::fake()->image('logo-marca.png', 240, 80);
        $faviconPng = UploadedFile::fake()->image('favicon-tab.png', 64, 64);

        Livewire::actingAs($superAdmin)
            ->test(GestionConfiguracionSitio::class)
            ->set('archivoLogoClaro', $logoPng)
            ->set('archivoFavicon', $faviconPng)
            ->call('guardar')
            ->assertHasNoErrors();

        $config = ConfiguracionSitio::obtener()->fresh();
        $this->assertNotNull($config->logo_claro);
        $this->assertNotNull($config->favicon);
        Storage::disk('public')->assertExists($config->logo_claro);
        Storage::disk('public')->assertExists($config->favicon);

        // Verificar que la página pública y el panel incluyen el favicon en <head> para Chrome/Brave
        $this->get(route('inicio'))
            ->assertOk()
            ->assertSee('rel="icon"', false)
            ->assertSee('rel="shortcut icon"', false)
            ->assertSee($config->urlFavicon(), false);

        $this->actingAs($superAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Vista previa Certificados')
            ->assertSee($config->urlFavicon(), false);

        // 2. Vista previa de certificados en el área de Super Administrador
        $certificado = Certificado::query()->create([
            'codigo_verificacion' => '11111111-2222-4333-8444-555555555555',
            'usuario_id' => $this->estudiante->id,
            'curso_id' => $this->curso->id,
            'emitido_en' => now(),
        ]);

        Livewire::actingAs($superAdmin)
            ->test(GestionCursos::class)
            ->call('cambiarPestana', 'certificados')
            ->set('certificadoEstudiantePreview', 'Carlos Simulación')
            ->assertSee('Vista Previa Oficial · Super Administrador')
            ->assertSee('Carlos Simulación')
            ->assertSee($config->urlLogoClaro(), false)
            ->call('abrirVistaPreviaCertificado', $certificado->id)
            ->assertSet('mostrarModalCertificado', true)
            ->assertSee('11111111-2222-4333-8444-555555555555')
            ->assertSee($this->estudiante->nombre);

        // Editor no SuperAdmin no puede abrir la vista previa reservada al Super Administrador
        Livewire::actingAs($this->instructor)
            ->test(GestionCursos::class)
            ->call('abrirVistaPreviaCertificado', $certificado->id)
            ->assertForbidden();

        // 3. SuperAdmin puede quitar el favicon limpiamente
        $rutaFaviconPrevia = $config->favicon;
        Livewire::actingAs($superAdmin)
            ->test(GestionConfiguracionSitio::class)
            ->call('eliminarImagenMarca', 'favicon')
            ->assertHasNoErrors();

        $this->assertNull(ConfiguracionSitio::obtener()->fresh()->favicon);
        Storage::disk('public')->assertMissing($rutaFaviconPrevia);
    }
}
