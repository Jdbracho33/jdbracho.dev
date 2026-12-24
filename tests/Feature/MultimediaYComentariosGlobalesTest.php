<?php

namespace Tests\Feature;

use App\Enums\EstadoComentarioEnum;
use App\Enums\EstadoPublicacionEnum;
use App\Enums\NivelCursoEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\TipoContenidoLeccionEnum;
use App\Enums\TipoPublicacionCanalEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Livewire\Academia\AulaVirtual;
use App\Livewire\Admin\GestionBlog;
use App\Livewire\Admin\GestionCanal;
use App\Livewire\Admin\GestionConfiguracionSitio;
use App\Livewire\Admin\GestionCursos;
use App\Livewire\Admin\GestionPortafolio;
use App\Livewire\Admin\GestionProgramas;
use App\Livewire\Publico\CajaComentarios;
use App\Livewire\Publico\EvaluadorQuizzesTemario;
use App\Models\Articulo;
use App\Models\Certificado;
use App\Models\Comentario;
use App\Models\ConfiguracionSitio;
use App\Models\Curso;
use App\Models\EvaluacionModulo;
use App\Models\IntentoQuizTemario;
use App\Models\Leccion;
use App\Models\ModuloCurso;
use App\Models\Programa;
use App\Models\ProyectoPortafolio;
use App\Models\PublicacionCanal;
use App\Models\Rol;
use App\Models\ServicioAgencia;
use App\Models\Usuario;
use App\Services\ServicioBloquesMultimedia;
use Database\Seeders\PermisosBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MultimediaYComentariosGlobalesTest extends TestCase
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

        $this->superAdmin = Usuario::factory()->create(['nombre' => 'Super Admin']);
        $this->superAdmin->roles()->attach($rolSuper->id);

        $this->editor = Usuario::factory()->create(['nombre' => 'Editor Multimedia']);
        $this->editor->roles()->attach($rolEditor->id);

        $this->estudiante = Usuario::factory()->create(['nombre' => 'Estudiante Activo']);
        $this->estudiante->roles()->attach($rolEstudiante->id);
    }

    public function test_temario_multimedia_en_portafolio_servicios_programas_blog_y_canal_con_archivos_y_limpieza(): void
    {
        Storage::fake('public');

        // 1. PORTAFOLIO: Proyecto con foto subida, video MP4 subido, texto Markdown y reordenamiento
        $fotoProyecto = UploadedFile::fake()->image('captura-erp.png', 640, 360);
        $videoProyecto = UploadedFile::fake()->create('demo-erp.mp4', 120, 'video/mp4');

        $compPortafolio = Livewire::actingAs($this->editor)
            ->test(GestionPortafolio::class)
            ->call('abrirModalCrearProyecto')
            ->set('proyecto_titulo', 'Sistema Multisede Multimedia')
            ->set('proyecto_slug', 'sistema-multisede-multimedia')
            ->set('proyecto_categoria', 'ERP')
            ->set('proyecto_resumen', 'Caso práctico completo con fotos, video y documentación paso a paso.')
            ->call('agregarEtapaMultimedia', 'imagen')
            ->call('agregarEtapaMultimedia', 'video')
            ->call('agregarEtapaMultimedia', 'escrito');

        $etapasP = $compPortafolio->get('etapasMultimedia');
        $this->assertCount(3, $etapasP);

        $compPortafolio
            ->set('etapasMultimedia.0.titulo', 'Pantalla Principal')
            ->set('etapasMultimedia.0.imagen_leyenda', 'Vista de tablero comercial')
            ->set("archivosEtapaImagen.{$etapasP[0]['id']}", $fotoProyecto)
            ->set('etapasMultimedia.1.titulo', 'Recorrido en Video')
            ->set("archivosEtapaVideo.{$etapasP[1]['id']}", $videoProyecto)
            ->set('etapasMultimedia.2.titulo', 'Notas Técnicas')
            ->set('etapasMultimedia.2.contenido', '## Arquitectura limpia con ACID')
            ->call('moverEtapaMultimedia', 2, 'arriba')
            ->call('guardarProyecto')
            ->assertHasNoErrors();

        $proyecto = ProyectoPortafolio::where('slug', 'sistema-multisede-multimedia')->firstOrFail();
        $this->assertCount(3, $proyecto->etapas_json);
        $this->assertSame('Notas Técnicas', $proyecto->etapas_json[1]['titulo']);
        $rutaImgProy = (string) $proyecto->etapas_json[0]['imagen'];
        $rutaVidProy = (string) $proyecto->etapas_json[2]['video_archivo'];
        Storage::disk('public')->assertExists($rutaImgProy);
        Storage::disk('public')->assertExists($rutaVidProy);

        // Vista pública del proyecto renderiza los bloques multimedia y la caja de comentarios
        $this->get(route('portafolio.mostrar', ['slug' => $proyecto->slug]))
            ->assertOk()
            ->assertSee('Pantalla Principal')
            ->assertSee('Recorrido en Video')
            ->assertSee('Comentarios y Preguntas');

        // 2. SERVICIOS: Servicio de agencia con etapa vinculada
        Livewire::actingAs($this->editor)
            ->test(GestionPortafolio::class)
            ->call('abrirModalCrearServicio')
            ->set('servicio_nombre', 'Auditoría Cloud & DevOps')
            ->set('servicio_slug', 'auditoria-cloud-devops')
            ->set('servicio_descripcion_corta', 'Revisión completa de servidores, contenedores y seguridad.')
            ->call('agregarEtapaMultimedia', 'vinculado')
            ->set('etapasMultimedia.0.titulo', 'Entregables visuales')
            ->set('etapasMultimedia.0.contenido', 'Incluye reporte PDF y sesión grabada.')
            ->set('etapasMultimedia.0.video_url', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ')
            ->call('guardarServicio')
            ->assertHasNoErrors();

        $servicio = ServicioAgencia::where('slug', 'auditoria-cloud-devops')->firstOrFail();
        $this->assertCount(1, $servicio->etapasNormalizadas());
        $this->get(route('portafolio.index'))
            ->assertOk()
            ->assertSee('Ver detalles multimedia (1)');

        // 3. PROGRAMAS: Programa con captura + video YouTube + bloque enlace
        Livewire::actingAs($this->editor)
            ->test(GestionProgramas::class)
            ->call('abrirModalCrearPrograma')
            ->set('nombre', 'Suite Inventario Multimedia')
            ->set('slug', 'suite-inventario-multimedia')
            ->set('categoria', 'Empresarial')
            ->set('resumen', 'Software con recorridos en foto, video y guías paso a paso.')
            ->set('tipo_acceso_id', TipoAccesoEnum::GRATUITO->value)
            ->set('visibilidad_id', VisibilidadContenidoEnum::PUBLICA->value)
            ->set('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->call('agregarEtapaMultimedia', 'video')
            ->set('etapasMultimedia.0.titulo', 'Video de instalación')
            ->set('etapasMultimedia.0.video_url', 'https://vimeo.com/123456789')
            ->call('guardarPrograma')
            ->assertHasNoErrors();

        $programa = Programa::where('slug', 'suite-inventario-multimedia')->firstOrFail();
        $this->get(route('programas.mostrar', ['slug' => $programa->slug]))
            ->assertOk()
            ->assertSee('Video de instalación')
            ->assertSee('Comentarios y Preguntas');

        // 4. BLOG: Artículo con bloques multimedia (incluso sin Markdown principal obligatorio)
        $fotoBlog = UploadedFile::fake()->image('diagrama-blog.png', 400, 220);
        $compBlog = Livewire::actingAs($this->editor)
            ->test(GestionBlog::class)
            ->call('abrirModalCrear')
            ->set('titulo', 'Guía Visual de Arquitectura en Capas')
            ->set('slug', 'guia-visual-arquitectura-capas')
            ->set('extracto', 'Artículo enriquecido con fotos, videos y pasos interactivos.')
            ->set('contenido_markdown', '')
            ->call('agregarEtapaMultimedia', 'vinculado');

        $etapasBlog = $compBlog->get('etapasMultimedia');
        $compBlog
            ->set('etapasMultimedia.0.titulo', 'Diagrama Principal')
            ->set('etapasMultimedia.0.contenido', 'Separación estricta entre Controladores, Livewire y Servicios.')
            ->set("archivosEtapaImagen.{$etapasBlog[0]['id']}", $fotoBlog)
            ->call('guardarArticulo')
            ->assertHasNoErrors();

        $articulo = Articulo::where('slug', 'guia-visual-arquitectura-capas')->firstOrFail();
        $rutaImgBlog = (string) $articulo->etapas_json[0]['imagen'];
        Storage::disk('public')->assertExists($rutaImgBlog);

        $this->get(route('blog.mostrar', ['slug' => $articulo->slug]))
            ->assertOk()
            ->assertSee('Diagrama Principal');

        // 5. CANAL: Publicación con bloques multimedia y página de detalle /canal/{slug}
        Livewire::actingAs($this->editor)
            ->test(GestionCanal::class)
            ->call('abrirModalCrear')
            ->set('titulo', 'Taller Multimedia de Despliegue')
            ->set('slug', 'taller-multimedia-despliegue')
            ->set('tipo_publicacion_id', TipoPublicacionCanalEnum::TUTORIAL_CORTO->value)
            ->set('resumen', 'Aprende a desplegar tu plataforma con guías visuales.')
            ->call('agregarEtapaMultimedia', 'enlace')
            ->set('etapasMultimedia.0.titulo', 'Guía oficial del taller')
            ->set('etapasMultimedia.0.enlace_url', 'https://laravel.com/docs')
            ->set('etapasMultimedia.0.enlace_titulo', 'Abrir documentación')
            ->call('guardar')
            ->assertHasNoErrors();

        $pubCanal = PublicacionCanal::where('slug', 'taller-multimedia-despliegue')->firstOrFail();
        $this->get(route('canal.mostrar', ['slug' => $pubCanal->slug]))
            ->assertOk()
            ->assertSee('Guía oficial del taller')
            ->assertSee('Comentarios y Preguntas');

        // Seguridad: bloquea SVG en etapas y enlaces javascript:
        $svgMalicioso = UploadedFile::fake()->create('xss.svg', 5, 'image/svg+xml');
        $compSec = Livewire::actingAs($this->editor)
            ->test(GestionBlog::class)
            ->call('abrirModalCrear')
            ->set('titulo', 'Intento Inseguro Bloqueado')
            ->set('extracto', 'Validación estricta de seguridad en etapas.')
            ->call('agregarEtapaMultimedia', 'imagen');
        $etSec = $compSec->get('etapasMultimedia');
        $compSec
            ->set("archivosEtapaImagen.{$etSec[0]['id']}", $svgMalicioso)
            ->call('guardarArticulo')
            ->assertHasErrors(["archivosEtapaImagen.{$etSec[0]['id']}"]);

        // Limpieza al eliminar: borra archivos físicos subidos en Portafolio y Blog
        Livewire::actingAs($this->editor)
            ->test(GestionPortafolio::class)
            ->call('eliminarProyecto', $proyecto->id);
        Storage::disk('public')->assertMissing($rutaImgProy);
        Storage::disk('public')->assertMissing($rutaVidProy);

        Livewire::actingAs($this->editor)
            ->test(GestionBlog::class)
            ->call('eliminarArticulo', $articulo->id);
        Storage::disk('public')->assertMissing($rutaImgBlog);
    }

    public function test_comentarios_autoaprobados_en_todos_los_modulos_y_acciones_admin(): void
    {
        $proyecto = ProyectoPortafolio::query()->create([
            'titulo' => 'Proyecto Comentable',
            'slug' => 'proyecto-comentable',
            'categoria' => 'Web',
            'resumen' => 'Resumen de proyecto con comentarios.',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);
        $programa = Programa::query()->create([
            'nombre' => 'Programa Comentable',
            'slug' => 'programa-comentable',
            'categoria' => 'Utilidad',
            'resumen' => 'Resumen de programa con comentarios.',
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);
        $canal = PublicacionCanal::query()->create([
            'titulo' => 'Video Comentable',
            'slug' => 'video-comentable',
            'tipo_publicacion_id' => TipoPublicacionCanalEnum::YOUTUBE->value,
            'resumen' => 'Resumen del video de canal.',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
        ]);

        // Visitante comenta en Portafolio, Programa y Canal -> todos APROBADOS de inmediato
        foreach ([
            [ProyectoPortafolio::class, $proyecto->id, 'Gran proyecto de portafolio'],
            [Programa::class, $programa->id, 'Excelente herramienta gratuita'],
            [PublicacionCanal::class, $canal->id, 'Muy claro el tutorial del canal'],
        ] as [$clase, $id, $texto]) {
            Livewire::test(CajaComentarios::class, ['tipoModelo' => $clase, 'modeloId' => $id])
                ->set('autor_nombre', 'Visitante Real')
                ->set('contenido', $texto)
                ->call('publicarComentario')
                ->assertHasNoErrors()
                ->assertSee($texto);

            $com = Comentario::where('comentable_type', $clase)->where('comentable_id', $id)->firstOrFail();
            $this->assertSame(EstadoComentarioEnum::APROBADO, $com->estado_comentario_id);
        }

        $comentarioProyecto = Comentario::where('comentable_type', ProyectoPortafolio::class)->firstOrFail();

        // Estudiante normal NO puede desactivar ni eliminar comentarios ni desactivar el recurso (403)
        Livewire::actingAs($this->estudiante)
            ->test(CajaComentarios::class, ['tipoModelo' => ProyectoPortafolio::class, 'modeloId' => $proyecto->id])
            ->call('desactivarComentario', $comentarioProyecto->id)
            ->assertForbidden();

        Livewire::actingAs($this->estudiante)
            ->test(CajaComentarios::class, ['tipoModelo' => ProyectoPortafolio::class, 'modeloId' => $proyecto->id])
            ->call('eliminarComentario', $comentarioProyecto->id)
            ->assertForbidden();

        Livewire::actingAs($this->estudiante)
            ->test(CajaComentarios::class, ['tipoModelo' => ProyectoPortafolio::class, 'modeloId' => $proyecto->id])
            ->call('alternarComentariosRecurso')
            ->assertForbidden();

        // Administrador desactiva el comentario en línea -> oculto del público
        Livewire::actingAs($this->superAdmin)
            ->test(CajaComentarios::class, ['tipoModelo' => ProyectoPortafolio::class, 'modeloId' => $proyecto->id])
            ->call('desactivarComentario', $comentarioProyecto->id)
            ->assertDontSee('Gran proyecto de portafolio');
        $this->assertSame(EstadoComentarioEnum::RECHAZADO, $comentarioProyecto->fresh()->estado_comentario_id);

        // Administrador elimina comentario permanentemente
        $comentarioPrograma = Comentario::where('comentable_type', Programa::class)->firstOrFail();
        Livewire::actingAs($this->superAdmin)
            ->test(CajaComentarios::class, ['tipoModelo' => Programa::class, 'modeloId' => $programa->id])
            ->call('eliminarComentario', $comentarioPrograma->id);
        $this->assertDatabaseMissing('comentarios', ['id' => $comentarioPrograma->id]);

        // Administrador desactiva comentarios SOLO en el proyecto -> bloquea envíos ahí pero permite en Canal
        Livewire::actingAs($this->superAdmin)
            ->test(CajaComentarios::class, ['tipoModelo' => ProyectoPortafolio::class, 'modeloId' => $proyecto->id])
            ->call('alternarComentariosRecurso');
        $this->assertFalse($proyecto->fresh()->comentarios_habilitados);

        auth()->logout();
        Livewire::test(CajaComentarios::class, ['tipoModelo' => ProyectoPortafolio::class, 'modeloId' => $proyecto->id])
            ->set('autor_nombre', 'Bloqueado')
            ->set('contenido', 'Intento en proyecto con comentarios desactivados')
            ->call('publicarComentario')
            ->assertHasErrors(['contenido']);

        Livewire::test(CajaComentarios::class, ['tipoModelo' => PublicacionCanal::class, 'modeloId' => $canal->id])
            ->set('autor_nombre', 'Otro Visitante')
            ->set('contenido', 'En canal sigue abierto correctamente')
            ->call('publicarComentario')
            ->assertHasNoErrors();
    }

    public function test_super_admin_controla_comentarios_globalmente_y_modo_moderacion(): void
    {
        $articulo = Articulo::query()->create([
            'titulo' => 'Artículo Control Global',
            'slug' => 'articulo-control-global',
            'extracto' => 'Prueba de control global de comentarios.',
            'contenido_markdown' => '## Contenido base',
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA->value,
        ]);

        // 1. Super Admin desactiva comentarios globalmente desde Configuración del Sitio
        Livewire::actingAs($this->superAdmin)
            ->test(GestionConfiguracionSitio::class)
            ->set('comentarios_habilitados_global', false)
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertFalse(ConfiguracionSitio::obtener()->comentariosHabilitadosGlobal());

        auth()->logout();
        Livewire::test(CajaComentarios::class, ['tipoModelo' => Articulo::class, 'modeloId' => $articulo->id])
            ->set('autor_nombre', 'Visitante Bloqueado')
            ->set('contenido', 'No debe poder publicar cuando está desactivado globalmente')
            ->call('publicarComentario')
            ->assertHasErrors(['contenido']);

        // 2. Super Admin reactiva comentarios globalmente y cambia a moderación manual desde /admin/blog
        Livewire::actingAs($this->superAdmin)
            ->test(GestionBlog::class)
            ->call('alternarComentariosGlobal')
            ->call('alternarAutoAprobacionComentarios');

        $this->assertTrue(ConfiguracionSitio::obtener()->comentariosHabilitadosGlobal());
        $this->assertFalse(ConfiguracionSitio::obtener()->comentariosAutoaprobados());

        auth()->logout();
        Livewire::test(CajaComentarios::class, ['tipoModelo' => Articulo::class, 'modeloId' => $articulo->id])
            ->set('autor_nombre', 'Moderado Manual')
            ->set('contenido', 'Este comentario debe esperar aprobación manual')
            ->call('publicarComentario')
            ->assertHasNoErrors();

        $comManual = Comentario::where('autor_nombre', 'Moderado Manual')->firstOrFail();
        $this->assertSame(EstadoComentarioEnum::PENDIENTE, $comManual->estado_comentario_id);

        // Aprobación masiva en 1 clic
        Livewire::actingAs($this->editor)
            ->test(GestionBlog::class)
            ->call('aprobarTodosPendientes');
        $this->assertSame(EstadoComentarioEnum::APROBADO, $comManual->fresh()->estado_comentario_id);
    }

    public function test_apartado_quiz_en_temarios_suma_100_puntos_con_minimo_aprobatorio_50(): void
    {
        // Admin crea artículo con 3 quizzes cuyos pesos personalizados suman 100 pts (30 + 30 + 40)
        $comp = Livewire::actingAs($this->editor)
            ->test(GestionBlog::class)
            ->call('abrirModalCrear')
            ->set('titulo', 'Artículo con 3 Quizzes Acumulados')
            ->set('slug', 'articulo-tres-quizzes-acumulados')
            ->set('extracto', 'Demostración de suma acumulada de quizzes con mínimo 50 de 100 pts.')
            ->set('contenido_markdown', '## Introducción evaluada')
            ->call('agregarEtapaMultimedia', 'quiz')
            ->call('agregarEtapaMultimedia', 'quiz')
            ->call('agregarEtapaMultimedia', 'quiz');

        $etapas = $comp->get('etapasMultimedia');
        $this->assertCount(3, $etapas);

        $comp
            ->set('etapasMultimedia.0.titulo', 'Quiz 1')
            ->set('etapasMultimedia.0.quiz_puntos', 30)
            ->set('etapasMultimedia.0.quiz_preguntas.0.enunciado', '¿Pregunta 1 del Quiz 1?')
            ->set('etapasMultimedia.0.quiz_preguntas.0.opciones', ['Correcta A', 'Falsa B', '', ''])
            ->set('etapasMultimedia.0.quiz_preguntas.0.indice_correcto', 0)
            ->call('agregarPreguntaEtapaQuiz', 1)
            ->set('etapasMultimedia.1.titulo', 'Quiz 2')
            ->set('etapasMultimedia.1.quiz_puntos', 30)
            ->set('etapasMultimedia.1.quiz_preguntas.0.enunciado', '¿Pregunta 1 del Quiz 2?')
            ->set('etapasMultimedia.1.quiz_preguntas.0.opciones', ['Correcta Q2-1', 'Falsa Q2-1', '', ''])
            ->set('etapasMultimedia.1.quiz_preguntas.0.indice_correcto', 0)
            ->set('etapasMultimedia.1.quiz_preguntas.1.enunciado', '¿Pregunta 2 del Quiz 2?')
            ->set('etapasMultimedia.1.quiz_preguntas.1.opciones', ['Falsa Q2-2', 'Correcta Q2-2', '', ''])
            ->set('etapasMultimedia.1.quiz_preguntas.1.indice_correcto', 1)
            ->call('agregarPreguntaEtapaQuiz', 2)
            ->set('etapasMultimedia.2.titulo', 'Quiz 3')
            ->set('etapasMultimedia.2.quiz_puntos', 40)
            ->set('etapasMultimedia.2.quiz_preguntas.0.enunciado', '¿Pregunta 1 del Quiz 3?')
            ->set('etapasMultimedia.2.quiz_preguntas.0.opciones', ['Correcta Q3-1', 'Falsa Q3-1', '', ''])
            ->set('etapasMultimedia.2.quiz_preguntas.0.indice_correcto', 0)
            ->set('etapasMultimedia.2.quiz_preguntas.1.enunciado', '¿Pregunta 2 del Quiz 3?')
            ->set('etapasMultimedia.2.quiz_preguntas.1.opciones', ['Correcta Q3-2', 'Falsa Q3-2', '', ''])
            ->set('etapasMultimedia.2.quiz_preguntas.1.indice_correcto', 0)
            ->call('guardarArticulo')
            ->assertHasNoErrors();

        $articulo = Articulo::where('slug', 'articulo-tres-quizzes-acumulados')->firstOrFail();
        $etapasGuardadas = $articulo->etapas_json;
        $this->assertCount(3, $etapasGuardadas);

        // Seguridad: normalizarEtapas NO expone indice_correcto al público
        $norm = $articulo->etapasNormalizadas();
        $this->assertArrayNotHasKey('indice_correcto', $norm[0]['quiz_preguntas'][0]);

        $q1Id = $etapasGuardadas[0]['id'];
        $q1p1 = $etapasGuardadas[0]['quiz_preguntas'][0]['id'];
        $q2Id = $etapasGuardadas[1]['id'];
        $q2p1 = $etapasGuardadas[1]['quiz_preguntas'][0]['id'];
        $q2p2 = $etapasGuardadas[1]['quiz_preguntas'][1]['id'];
        $q3Id = $etapasGuardadas[2]['id'];
        $q3p1 = $etapasGuardadas[2]['quiz_preguntas'][0]['id'];
        $q3p2 = $etapasGuardadas[2]['quiz_preguntas'][1]['id'];

        $evalComp = Livewire::actingAs($this->estudiante)
            ->test(EvaluadorQuizzesTemario::class, ['tipoModelo' => Articulo::class, 'modeloId' => $articulo->id]);

        // 1. Quiz 1 al 100% -> 30 / 100 pts (todavía faltan 20 pts para 50/100)
        $evalComp
            ->set("respuestas.{$q1Id}.{$q1p1}", 0)
            ->call('calificarQuiz', $q1Id)
            ->assertSee('30.0')
            ->assertSee('Faltan 20.0 pts para aprobar');

        // 2. Quiz 2 al 50% (1 de 2) -> +15 pts => acumulado 45 / 100 pts (todavía faltan 5 pts)
        $evalComp
            ->set("respuestas.{$q2Id}.{$q2p1}", 0)
            ->set("respuestas.{$q2Id}.{$q2p2}", 0)
            ->call('calificarQuiz', $q2Id)
            ->assertSee('45.0')
            ->assertSee('Faltan 5.0 pts para aprobar');

        // 3. Quiz 3 al 50% (1 de 2) -> +20 pts => acumulado 65 / 100 pts -> APROBADO (>= 50/100)
        $evalComp
            ->set("respuestas.{$q3Id}.{$q3p1}", 0)
            ->set("respuestas.{$q3Id}.{$q3p2}", 1)
            ->call('calificarQuiz', $q3Id)
            ->assertSee('65.0')
            ->assertSee('Aprobado');

        $this->assertSame(3, IntentoQuizTemario::where('evaluable_type', Articulo::class)->where('evaluable_id', $articulo->id)->count());

        // Verificar distribución automática equitativa (0 = auto): 2 quizzes => 50 + 50 = 100 pts; 25 + 25 = 50 -> APROBADO
        $servicio = app(ServicioBloquesMultimedia::class);
        $resAuto = $servicio->calcularResumenQuizzes([
            ['id' => 'a', 'tipo' => 'quiz', 'quiz_puntos' => 0],
            ['id' => 'b', 'tipo' => 'quiz', 'quiz_puntos' => 0],
        ], ['a' => 50, 'b' => 50]);
        $this->assertSame(50.0, $resAuto['puntos_acumulados']);
        $this->assertTrue($resAuto['aprobado']);
        $this->assertSame(0.0, $resAuto['puntos_faltantes']);

        // Eliminar el artículo limpia los intentos de quiz asociados
        Livewire::actingAs($this->editor)
            ->test(GestionBlog::class)
            ->call('eliminarArticulo', $articulo->id);
        $this->assertSame(0, IntentoQuizTemario::where('evaluable_type', Articulo::class)->where('evaluable_id', $articulo->id)->count());
    }

    public function test_academia_suma_quizzes_de_modulos_y_leccion_sobre_100_con_minimo_50_para_certificado(): void
    {
        $curso = Curso::query()->create([
            'titulo' => 'Curso Acumulado 50 de 100',
            'slug' => 'curso-acumulado-50-de-100',
            'nivel_id' => NivelCursoEnum::INTERMEDIO->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'usuario_id' => $this->editor->id,
            'publicado_en' => now(),
        ]);

        $mod1 = ModuloCurso::query()->create(['curso_id' => $curso->id, 'titulo' => 'Módulo 1', 'orden' => 1]);
        $mod2 = ModuloCurso::query()->create(['curso_id' => $curso->id, 'titulo' => 'Módulo 2', 'orden' => 2]);

        // Crear lección por etapas con un bloque Quiz integrado desde GestionCursos
        $compCursos = Livewire::actingAs($this->editor)
            ->test(GestionCursos::class)
            ->call('gestionarTemario', $curso->id)
            ->call('abrirModalLeccion', $mod1->id, TipoContenidoLeccionEnum::ETAPAS->value)
            ->set('leccion_titulo', 'Lección Interactiva con Quiz')
            ->set('leccion_etapas', [])
            ->call('agregarEtapa', 'quiz')
            ->set('leccion_etapas.0.titulo', 'Quiz en Lección')
            ->set('leccion_etapas.0.quiz_preguntas.0.enunciado', '¿Qué framework usa este proyecto?')
            ->set('leccion_etapas.0.quiz_preguntas.0.opciones', ['Laravel 12', 'Django', '', ''])
            ->set('leccion_etapas.0.quiz_preguntas.0.indice_correcto', 0)
            ->call('guardarLeccion')
            ->assertHasNoErrors();

        $leccion = Leccion::query()->where('modulo_curso_id', $mod1->id)->firstOrFail();

        // Agregar evaluación de módulo en Módulo 1 y Módulo 2 (total 3 quizzes en el curso: ~33.3 pts c/u)
        $eval1 = EvaluacionModulo::query()->create([
            'modulo_curso_id' => $mod1->id,
            'titulo' => 'Quiz Módulo 1',
            'puntaje_minimo' => 50,
            'obligatoria' => true,
            'activa' => true,
        ]);
        $preg1 = $eval1->preguntas()->create([
            'enunciado' => '¿PHP 8.3 soporta enums respaldados?',
            'opciones_json' => ['Sí', 'No'],
            'indice_correcto' => 0,
            'orden' => 1,
        ]);

        $eval2 = EvaluacionModulo::query()->create([
            'modulo_curso_id' => $mod2->id,
            'titulo' => 'Quiz Módulo 2',
            'puntaje_minimo' => 50,
            'obligatoria' => true,
            'activa' => true,
        ]);
        $eval2->preguntas()->create([
            'enunciado' => '¿Livewire 3 usa #[Locked]?',
            'opciones_json' => ['Sí', 'No'],
            'indice_correcto' => 0,
            'orden' => 1,
        ]);

        // Estudiante completa la lección (100%), pero aún tiene 0/100 en quizzes -> certificado bloqueado
        $aula = Livewire::actingAs($this->estudiante)
            ->test(AulaVirtual::class, ['curso' => $curso->slug])
            ->call('alternarCompletada')
            ->assertSet('progresoPorcentaje', 100)
            ->assertSet('codigoCertificado', null)
            ->assertSet('evaluacionesPendientes', 1);

        // Completa Quiz Módulo 1 al 100% -> 33.3 / 100 pts (< 50) -> certificado aún bloqueado
        $aula->call('abrirEvaluacion', $eval1->id)
            ->set("respuestasEvaluacion.{$preg1->id}", 0)
            ->call('enviarEvaluacion')
            ->assertSet('codigoCertificado', null)
            ->assertSet('evaluacionesPendientes', 1);

        // Completa Quiz de la Lección al 100% -> +33.3 pts => acumulado 66.7 / 100 pts (>= 50!) -> emite certificado UUID
        $etapaQuizId = $leccion->etapas_json[0]['id'];
        $pregLeccionId = $leccion->etapas_json[0]['quiz_preguntas'][0]['id'];

        Livewire::actingAs($this->estudiante)
            ->test(EvaluadorQuizzesTemario::class, ['tipoModelo' => Leccion::class, 'modeloId' => $leccion->id])
            ->set("respuestas.{$etapaQuizId}.{$pregLeccionId}", 0)
            ->call('calificarQuiz', $etapaQuizId)
            ->assertDispatched('quiz-temario-calificado');

        $aula->call('refrescarTrasQuizTemario')
            ->assertSet('evaluacionesPendientes', 0);

        $this->assertTrue(
            Certificado::query()
                ->where('usuario_id', $this->estudiante->id)
                ->where('curso_id', $curso->id)
                ->exists()
        );
    }

    public function test_quizzes_ilimitados_en_temario_y_multiples_en_mismo_modulo(): void
    {
        // 1. Más de 30 quizzes en un mismo temario multimedia (sin límite) -> suma exacta = 100 pts
        $compBlog = Livewire::actingAs($this->editor)
            ->test(GestionBlog::class)
            ->call('abrirModalCrear')
            ->set('titulo', 'Temario Con 35 Quizzes Sin Limite')
            ->set('slug', 'temario-35-quizzes-sin-limite')
            ->set('extracto', 'Prueba de capacidad indefinida de quizzes por temario.')
            ->set('contenido_markdown', '');

        $etapas35 = [];
        for ($i = 1; $i <= 35; $i++) {
            $etapas35[] = [
                'id' => "q_{$i}",
                'tipo' => 'quiz',
                'titulo' => "Quiz {$i}",
                'contenido' => '',
                'quiz_puntos' => 0,
                'quiz_preguntas' => [
                    [
                        'id' => "p_{$i}",
                        'enunciado' => "¿Pregunta de verificación número {$i}?",
                        'opciones' => ['Correcta', 'Incorrecta', '', ''],
                        'indice_correcto' => 0,
                    ],
                ],
            ];
        }

        $compBlog
            ->set('etapasMultimedia', $etapas35)
            ->call('guardarArticulo')
            ->assertHasNoErrors();

        $art35 = Articulo::where('slug', 'temario-35-quizzes-sin-limite')->firstOrFail();
        $this->assertCount(35, $art35->etapas_json);

        $pesos35 = app(ServicioBloquesMultimedia::class)->calcularPesosQuizzes($art35->etapas_json);
        $this->assertCount(35, $pesos35);
        $this->assertEqualsWithDelta(100.0, array_sum($pesos35), 0.001);

        // 2. Múltiples quizzes (4) dentro del MISMO módulo en Academia -> 25 pts c/u = 100 pts
        $curso = Curso::query()->create([
            'titulo' => 'Curso Múltiples Quizzes Por Módulo',
            'slug' => 'curso-multiples-quizzes-modulo',
            'nivel_id' => NivelCursoEnum::PRINCIPIANTE->value,
            'tipo_acceso_id' => TipoAccesoEnum::GRATUITO->value,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
            'usuario_id' => $this->editor->id,
            'publicado_en' => now(),
        ]);
        $modulo = ModuloCurso::query()->create(['curso_id' => $curso->id, 'titulo' => 'Módulo Único', 'orden' => 1]);

        for ($k = 1; $k <= 4; $k++) {
            Livewire::actingAs($this->editor)
                ->test(GestionCursos::class)
                ->call('abrirModalEvaluacion', $modulo->id)
                ->set('evaluacion_titulo', "Quiz {$k} del Módulo")
                ->set('evaluacion_preguntas', [
                    [
                        'enunciado' => "¿Pregunta {$k} del módulo único?",
                        'opciones' => ['Sí', 'No', '', ''],
                        'indice_correcto' => 0,
                    ],
                ])
                ->call('guardarEvaluacion')
                ->assertHasNoErrors();
        }

        $this->assertSame(4, $modulo->evaluaciones()->count());
    }
}
