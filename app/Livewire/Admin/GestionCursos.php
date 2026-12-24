<?php

namespace App\Livewire\Admin;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\NivelCursoEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\TipoContenidoLeccionEnum;
use App\Models\CategoriaContenido;
use App\Models\Certificado;
use App\Models\ConfiguracionSitio;
use App\Models\Curso;
use App\Models\EvaluacionModulo;
use App\Models\Leccion;
use App\Models\ModuloCurso;
use App\Models\PreguntaEvaluacion;
use App\Models\RutaAprendizaje;
use App\Models\Usuario;
use App\Services\ServicioAuditoria;
use App\Services\ServicioBloquesMultimedia;
use App\Services\ServicioMediaLecciones;
use App\Services\ServicioTemarioCurso;
use App\Traits\ConOrdenamientoTabla;
use App\Traits\ConSubidaAutorizada;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

#[Layout('components.layouts.admin', ['titulo' => 'Academia de Cursos LMS', 'moduloActivo' => 'cursos'])]
class GestionCursos extends Component
{
    use ConOrdenamientoTabla;
    use ConSubidaAutorizada;

    public string $pestana = 'cursos';

    public string $busqueda = '';

    // Modal Curso
    public bool $mostrarModalCurso = false;

    #[Locked]
    public ?int $cursoIdEdicion = null;

    public ?int $categoria_id = null;

    public string $titulo = '';

    public string $slug = '';

    public string $subtitulo = '';

    public string $descripcion_markdown = '';

    public int $nivel_id = 1;

    public int $tipo_acceso_id = 1;

    public int $estado_id = 2;

    public string $precio_usd = '0';

    public bool $destacado = false;

    public bool $comentarios_habilitados = true;

    // Gestión de Temario (Módulos y Lecciones)
    #[Locked]
    public ?int $cursoTemarioId = null;

    public string $nuevoModuloTitulo = '';

    public string $nuevoModuloDescripcion = '';

    #[Locked]
    public ?int $moduloIdEdicion = null;

    public string $modulo_titulo_edicion = '';

    public string $modulo_descripcion_edicion = '';

    #[Locked]
    public ?int $moduloParaLeccionId = null;

    #[Locked]
    public ?int $leccionIdEdicion = null;

    public bool $mostrarModalLeccion = false;

    public int $leccion_tipo_contenido_id = 1;

    public string $leccion_titulo = '';

    public string $leccion_resumen = '';

    public string $leccion_url_video = '';

    public string $leccion_imagen_url = '';

    public string $leccion_enlace_url = '';

    public string $leccion_enlace_titulo = '';

    public string $leccion_contenido_markdown = '';

    public int $leccion_duracion_minutos = 12;

    public bool $leccion_es_gratuita = false;

    public bool $leccion_publicada = true;

    public bool $leccion_comentarios_habilitados = true;

    #[Locked]
    public ?string $leccion_ruta_imagen_actual = null;

    #[Locked]
    public ?string $leccion_ruta_video_actual = null;

    public $archivoEscritoLeccion = null;

    public $archivoImagenLeccion = null;

    public $archivoVideoLeccion = null;

    /** @var array<int, array<string, mixed>> */
    public array $leccion_etapas = [];

    /** @var array<string, mixed> */
    public array $archivosEtapaImagen = [];

    /** @var array<string, mixed> */
    public array $archivosEtapaVideo = [];

    /** @var array<string, mixed> */
    public array $archivosEtapaEscrito = [];

    // Rutas de Aprendizaje
    public bool $mostrarModalRuta = false;

    #[Locked]
    public ?int $rutaIdEdicion = null;

    public string $ruta_nombre = '';

    public string $ruta_slug = '';

    public string $ruta_descripcion = '';

    public int $ruta_nivel_id = 1;

    /** @var array<int> */
    public array $ruta_cursos_ids = [];

    // Evaluaciones / Quizzes por Módulo (ilimitados por módulo)
    public bool $mostrarModalEvaluacion = false;

    #[Locked]
    public ?int $evaluacionModuloId = null;

    #[Locked]
    public ?int $evaluacionIdEdicion = null;

    public string $evaluacion_titulo = '';

    public string $evaluacion_descripcion = '';

    public int $evaluacion_puntaje_minimo = 50;

    public bool $evaluacion_obligatoria = true;

    public bool $evaluacion_activa = true;

    /** @var array<int, array<string, mixed>> */
    public array $evaluacion_preguntas = [];

    // Categorías rápidas
    public string $nuevaCategoriaNombre = '';

    public string $nuevaCategoriaTipo = 'cursos';

    // Vista Previa de Certificados (Super Administrador)
    public ?int $certificadoCursoPreviewId = null;

    public string $certificadoEstudiantePreview = 'Ana María González';

    #[Locked]
    public ?int $certificadoModalId = null;

    public bool $mostrarModalCertificado = false;

    protected function columnasOrdenables(): array
    {
        return [
            'titulo' => 'cursos.titulo',
            'estado_id' => 'cursos.estado_id',
            'created_at' => 'cursos.created_at',
        ];
    }

    public function mount(): void
    {
        $pestanaSolicitada = (string) request()->query('pestana', '');
        if ($pestanaSolicitada !== '') {
            $this->cambiarPestana($pestanaSolicitada);
        }
    }

    public function cambiarPestana(string $pestana): void
    {
        $permitidas = ['cursos', 'temario', 'rutas', 'categorias'];
        if (Auth::user()?->esSuperAdminActivo()) {
            $permitidas[] = 'certificados';
        }

        if (in_array($pestana, $permitidas, true)) {
            $this->resetValidation();
            $this->pestana = $pestana;
            if ($pestana === 'temario' && $this->cursoTemarioId === null) {
                $this->cursoTemarioId = Curso::query()->orderByDesc('id')->value('id');
            }
            if ($pestana === 'certificados' && $this->certificadoCursoPreviewId === null) {
                $this->certificadoCursoPreviewId = Curso::query()->orderByDesc('id')->value('id');
            }
        }
    }

    public function abrirVistaPreviaCertificado(int $certificadoId): void
    {
        $this->autorizarSuperAdmin();
        $this->certificadoModalId = Certificado::query()->findOrFail($certificadoId)->id;
        $this->mostrarModalCertificado = true;
    }

    public function cerrarVistaPreviaCertificado(): void
    {
        $this->mostrarModalCertificado = false;
        $this->certificadoModalId = null;
    }

    public function updatedMostrarModalRuta(bool $valor): void
    {
        $this->resetValidation();
        if (! $valor) {
            $this->rutaIdEdicion = null;
            $this->reset(['ruta_nombre', 'ruta_slug', 'ruta_descripcion', 'ruta_cursos_ids']);
        }
    }

    public function updatedMostrarModalLeccion(bool $valor): void
    {
        if (! $valor) {
            $this->resetearEstadoModalLeccion();
        }
    }

    public function updatedArchivoEscritoLeccion(ServicioMediaLecciones $servicioMedia): void
    {
        $this->autorizarGestion();

        $this->validate([
            'archivoEscritoLeccion' => ['required', 'file', 'extensions:txt,md', 'mimetypes:text/plain,text/markdown,text/x-markdown,application/octet-stream', 'max:2048'],
        ], [
            'archivoEscritoLeccion.extensions' => 'Solo se admiten documentos de texto plano (.txt) o Markdown (.md).',
            'archivoEscritoLeccion.mimetypes' => 'El contenido del archivo debe ser texto plano o Markdown válido.',
            'archivoEscritoLeccion.max' => 'El archivo escrito no debe superar los 2 MB.',
        ]);

        try {
            $contenido = $servicioMedia->leerArchivoTextoSeguro($this->archivoEscritoLeccion);
        } catch (DomainException $e) {
            $this->archivoEscritoLeccion = null;
            $this->addError('archivoEscritoLeccion', $e->getMessage());

            return;
        }

        $this->archivoEscritoLeccion = null;
        $this->leccion_contenido_markdown = trim($contenido);
        $this->dispatch('alerta', mensaje: 'Contenido del archivo cargado en el editor escrito.', tipo: 'info');
    }

    public function updatedArchivosEtapaEscrito(mixed $archivo, string $etapaId, ServicioMediaLecciones $servicioMedia): void
    {
        $this->autorizarGestion();

        $this->validate([
            "archivosEtapaEscrito.{$etapaId}" => ['required', 'file', 'extensions:txt,md', 'mimetypes:text/plain,text/markdown,text/x-markdown,application/octet-stream', 'max:2048'],
        ], [
            "archivosEtapaEscrito.{$etapaId}.extensions" => 'Solo se admiten archivos .txt o .md en la etapa.',
            "archivosEtapaEscrito.{$etapaId}.mimetypes" => 'El archivo de etapa debe ser texto plano o Markdown válido.',
        ]);

        try {
            $contenido = $servicioMedia->leerArchivoTextoSeguro($archivo);
        } catch (DomainException $e) {
            unset($this->archivosEtapaEscrito[$etapaId]);
            $this->addError("archivosEtapaEscrito.{$etapaId}", $e->getMessage());

            return;
        }

        unset($this->archivosEtapaEscrito[$etapaId]);

        foreach ($this->leccion_etapas as $idx => $etapa) {
            if (($etapa['id'] ?? '') === $etapaId) {
                $this->leccion_etapas[$idx]['contenido'] = trim($contenido);
                break;
            }
        }
        $this->dispatch('alerta', mensaje: 'Texto del archivo cargado en la etapa.', tipo: 'info');
    }

    public function abrirModalCrearCurso(): void
    {
        $this->autorizarGestion();
        $this->resetValidation();

        $this->cursoIdEdicion = null;
        $this->categoria_id = CategoriaContenido::query()->whereIn('tipo', ['cursos', 'general'])->value('id');
        $this->titulo = '';
        $this->slug = '';
        $this->subtitulo = '';
        $this->descripcion_markdown = '';
        $this->nivel_id = NivelCursoEnum::PRINCIPIANTE->value;
        $this->tipo_acceso_id = TipoAccesoEnum::GRATUITO->value;
        $this->estado_id = EstadoPublicacionEnum::PUBLICADO->value;
        $this->precio_usd = '0';
        $this->destacado = false;
        $this->comentarios_habilitados = true;
        $this->mostrarModalCurso = true;
    }

    public function abrirModalEditarCurso(int $cursoId): void
    {
        $this->autorizarGestion();
        $curso = Curso::query()->findOrFail($cursoId);

        $this->resetValidation();
        $this->cursoIdEdicion = $curso->id;
        $this->categoria_id = $curso->categoria_id;
        $this->titulo = $curso->titulo;
        $this->slug = $curso->slug;
        $this->subtitulo = (string) ($curso->subtitulo ?? '');
        $this->descripcion_markdown = (string) ($curso->descripcion_markdown ?? '');
        $this->nivel_id = $curso->nivel_id->value;
        $this->tipo_acceso_id = $curso->tipo_acceso_id->value;
        $this->estado_id = $curso->estado_id->value;
        $this->precio_usd = (string) $curso->precio_usd;
        $this->destacado = $curso->destacado;
        $this->comentarios_habilitados = (bool) ($curso->comentarios_habilitados ?? true);
        $this->mostrarModalCurso = true;
    }

    public function guardarCurso(): void
    {
        $this->autorizarGestion();
        $this->slug = rtrim(Str::limit(Str::slug($this->slug ?: $this->titulo), 160, ''), '-');

        $datos = $this->validate([
            'categoria_id' => ['nullable', 'integer', 'exists:categorias_contenido,id'],
            'titulo' => ['required', 'string', 'min:3', 'max:180'],
            'slug' => ['required', 'string', 'max:160', Rule::unique('cursos', 'slug')->ignore($this->cursoIdEdicion)],
            'subtitulo' => ['nullable', 'string', 'max:260'],
            'descripcion_markdown' => ['nullable', 'string'],
            'nivel_id' => ['required', 'integer', 'in:1,2,3'],
            'tipo_acceso_id' => ['required', 'integer', 'in:1,2,3'],
            'estado_id' => ['required', 'integer', 'in:1,2,3'],
            'precio_usd' => ['required', 'numeric', 'min:0', 'max:999999'],
            'destacado' => ['boolean'],
            'comentarios_habilitados' => ['boolean'],
        ]);

        DB::transaction(function () use ($datos): void {
            $payload = [
                'categoria_id' => $datos['categoria_id'] ?: null,
                'titulo' => trim($datos['titulo']),
                'slug' => $datos['slug'],
                'subtitulo' => trim((string) $datos['subtitulo']) !== '' ? trim((string) $datos['subtitulo']) : null,
                'descripcion_markdown' => trim((string) $datos['descripcion_markdown']) !== '' ? $datos['descripcion_markdown'] : null,
                'nivel_id' => (int) $datos['nivel_id'],
                'tipo_acceso_id' => (int) $datos['tipo_acceso_id'],
                'estado_id' => (int) $datos['estado_id'],
                'precio_usd' => (float) $datos['precio_usd'],
                'destacado' => (bool) $datos['destacado'],
                'comentarios_habilitados' => (bool) $datos['comentarios_habilitados'],
            ];

            if ($this->cursoIdEdicion !== null) {
                $curso = Curso::query()->findOrFail($this->cursoIdEdicion);
                if ((int) $datos['estado_id'] === EstadoPublicacionEnum::PUBLICADO->value && $curso->publicado_en === null) {
                    $payload['publicado_en'] = now();
                }
                $curso->update($payload);
            } else {
                $payload['usuario_id'] = Auth::id();
                if ((int) $datos['estado_id'] === EstadoPublicacionEnum::PUBLICADO->value) {
                    $payload['publicado_en'] = now();
                }
                $nuevo = Curso::query()->create($payload);
                $this->cursoTemarioId = $nuevo->id;
            }
        });

        $this->mostrarModalCurso = false;
        $this->cursoIdEdicion = null;
        $this->dispatch('alerta', mensaje: 'Curso guardado correctamente.', tipo: 'success');
    }

    public function eliminarCurso(int $cursoId, ServicioTemarioCurso $servicioTemario): void
    {
        $this->autorizarGestion();

        $eliminado = $servicioTemario->eliminarCurso($cursoId);
        if ($this->cursoTemarioId === $cursoId) {
            $this->cursoTemarioId = null;
        }
        if ($this->certificadoCursoPreviewId === $cursoId) {
            $this->certificadoCursoPreviewId = null;
        }

        ServicioAuditoria::registrar(
            'curso.eliminado',
            "Eliminó el curso '{$eliminado->titulo}' y su temario completo.",
            Curso::class,
            $cursoId
        );

        $this->dispatch('alerta', mensaje: 'Curso eliminado correctamente.', tipo: 'info');
    }

    public function gestionarTemario(int $cursoId): void
    {
        $this->cursoTemarioId = Curso::query()->findOrFail($cursoId)->id;
        $this->moduloIdEdicion = null;
        $this->pestana = 'temario';
    }

    public function agregarModulo(): void
    {
        $this->autorizarGestion();
        if (! $this->cursoTemarioId) {
            return;
        }

        $datos = $this->validate([
            'nuevoModuloTitulo' => ['required', 'string', 'min:2', 'max:180'],
            'nuevoModuloDescripcion' => ['nullable', 'string', 'max:320'],
        ]);

        $orden = ((int) ModuloCurso::query()->where('curso_id', $this->cursoTemarioId)->max('orden')) + 1;

        ModuloCurso::query()->create([
            'curso_id' => $this->cursoTemarioId,
            'titulo' => trim($datos['nuevoModuloTitulo']),
            'descripcion' => trim((string) $datos['nuevoModuloDescripcion']) !== '' ? trim((string) $datos['nuevoModuloDescripcion']) : null,
            'orden' => $orden,
        ]);

        $this->reset(['nuevoModuloTitulo', 'nuevoModuloDescripcion']);
        $this->dispatch('alerta', mensaje: 'Módulo añadido al temario.', tipo: 'success');
    }

    public function abrirEditarModulo(int $moduloId): void
    {
        $this->autorizarGestion();
        $modulo = ModuloCurso::query()->findOrFail($moduloId);

        $this->resetValidation();
        $this->moduloIdEdicion = $modulo->id;
        $this->modulo_titulo_edicion = $modulo->titulo;
        $this->modulo_descripcion_edicion = (string) ($modulo->descripcion ?? '');
    }

    public function cancelarEdicionModulo(): void
    {
        $this->moduloIdEdicion = null;
        $this->modulo_titulo_edicion = '';
        $this->modulo_descripcion_edicion = '';
        $this->resetValidation();
    }

    public function guardarEdicionModulo(): void
    {
        $this->autorizarGestion();
        if (! $this->moduloIdEdicion) {
            return;
        }

        $datos = $this->validate([
            'modulo_titulo_edicion' => ['required', 'string', 'min:2', 'max:180'],
            'modulo_descripcion_edicion' => ['nullable', 'string', 'max:320'],
        ]);

        $modulo = ModuloCurso::query()->findOrFail($this->moduloIdEdicion);
        $modulo->update([
            'titulo' => trim($datos['modulo_titulo_edicion']),
            'descripcion' => trim((string) ($datos['modulo_descripcion_edicion'] ?? '')) !== '' ? trim((string) $datos['modulo_descripcion_edicion']) : null,
        ]);

        $this->cancelarEdicionModulo();
        $this->dispatch('alerta', mensaje: 'Módulo actualizado correctamente.', tipo: 'success');
    }

    public function eliminarModulo(int $moduloId, ServicioTemarioCurso $servicioTemario): void
    {
        $this->autorizarGestion();

        $eliminado = $servicioTemario->eliminarModulo($moduloId);
        if ($this->moduloIdEdicion === $moduloId) {
            $this->cancelarEdicionModulo();
        }

        ServicioAuditoria::registrar(
            'curso.modulo_eliminado',
            "Eliminó el módulo '{$eliminado->titulo}' (curso #{$eliminado->curso_id}).",
            ModuloCurso::class,
            $moduloId
        );

        $this->dispatch('alerta', mensaje: 'Módulo y sus lecciones eliminados.', tipo: 'info');
    }

    public function abrirModalLeccion(int $moduloId, int $tipoContenidoId = 1): void
    {
        $this->autorizarGestion();
        $this->resetearEstadoModalLeccion();

        $tipo = TipoContenidoLeccionEnum::tryFrom($tipoContenidoId) ?? TipoContenidoLeccionEnum::ESCRITO;

        $this->moduloParaLeccionId = ModuloCurso::query()->findOrFail($moduloId)->id;
        $this->leccionIdEdicion = null;
        $this->leccion_tipo_contenido_id = $tipo->value;

        if ($tipo === TipoContenidoLeccionEnum::ETAPAS) {
            $this->leccion_etapas = [
                $this->crearPlantillaEtapa('vinculado', 'Etapa 1: Contenido vinculado'),
            ];
        }

        $this->mostrarModalLeccion = true;
    }

    public function abrirModalEditarLeccion(int $leccionId): void
    {
        $this->autorizarGestion();
        $leccion = Leccion::query()->findOrFail($leccionId);
        $this->resetearEstadoModalLeccion();

        $this->leccionIdEdicion = $leccion->id;
        $this->moduloParaLeccionId = $leccion->modulo_curso_id;
        $this->leccion_tipo_contenido_id = $leccion->tipoContenido()->value;
        $this->leccion_titulo = $leccion->titulo;
        $this->leccion_resumen = (string) ($leccion->resumen ?? '');
        $this->leccion_url_video = (string) ($leccion->url_video ?? '');
        $this->leccion_enlace_url = (string) ($leccion->urlEnlaceExterno() ?? '');
        $this->leccion_enlace_titulo = is_array($leccion->recursos_json) ? (string) ($leccion->recursos_json['enlace_titulo'] ?? '') : '';
        $this->leccion_contenido_markdown = (string) ($leccion->contenido_markdown ?? '');
        $this->leccion_duracion_minutos = max(1, (int) $leccion->duracion_minutos);
        $this->leccion_es_gratuita = (bool) $leccion->es_gratuita;
        $this->leccion_publicada = (bool) $leccion->publicada;
        $this->leccion_comentarios_habilitados = (bool) ($leccion->comentarios_habilitados ?? true);

        if ($leccion->ruta_imagen) {
            if (preg_match('/^https?:\/\//i', $leccion->ruta_imagen)) {
                $this->leccion_imagen_url = $leccion->ruta_imagen;
            } else {
                $this->leccion_ruta_imagen_actual = $leccion->ruta_imagen;
            }
        }

        if ($leccion->ruta_video) {
            $this->leccion_ruta_video_actual = $leccion->ruta_video;
        }

        if (is_array($leccion->etapas_json) && $leccion->etapas_json !== []) {
            $this->leccion_etapas = app(ServicioBloquesMultimedia::class)->prepararParaFormulario($leccion->etapas_json);
        } elseif ($this->leccion_tipo_contenido_id === TipoContenidoLeccionEnum::ETAPAS->value) {
            $this->leccion_etapas = [
                $this->crearPlantillaEtapa('vinculado', 'Etapa 1: Contenido vinculado'),
            ];
        }

        $this->mostrarModalLeccion = true;
    }

    public function cambiarTipoContenidoLeccion(int $tipoContenidoId): void
    {
        $this->autorizarGestion();
        $tipo = TipoContenidoLeccionEnum::tryFrom($tipoContenidoId);
        if (! $tipo) {
            return;
        }

        $this->resetValidation();
        $this->leccion_tipo_contenido_id = $tipo->value;

        if ($tipo === TipoContenidoLeccionEnum::ETAPAS && $this->leccion_etapas === []) {
            $etapaInicial = $this->crearPlantillaEtapa('vinculado', 'Etapa 1: Contenido inicial');
            if (trim($this->leccion_contenido_markdown) !== '') {
                $etapaInicial['contenido'] = $this->leccion_contenido_markdown;
            }
            if (trim($this->leccion_url_video) !== '') {
                $etapaInicial['video_url'] = trim($this->leccion_url_video);
            }
            if (trim($this->leccion_imagen_url) !== '') {
                $etapaInicial['imagen'] = trim($this->leccion_imagen_url);
            } elseif ($this->leccion_ruta_imagen_actual) {
                $etapaInicial['imagen'] = $this->leccion_ruta_imagen_actual;
            }
            $this->leccion_etapas = [$etapaInicial];
        }
    }

    public function agregarEtapa(string $tipo = 'escrito'): void
    {
        $this->autorizarGestion();
        if (! in_array($tipo, ServicioBloquesMultimedia::TIPOS_PERMITIDOS, true)) {
            $tipo = 'escrito';
        }

        $numero = count($this->leccion_etapas) + 1;
        $etiquetaTipo = match ($tipo) {
            'imagen' => 'Foto / Imagen',
            'video' => 'Video',
            'enlace' => 'Enlace / Link',
            'vinculado' => 'Escrito + Multimedia / Link',
            'quiz' => 'Quiz / Evaluación',
            default => 'Escrito',
        };

        $this->leccion_etapas[] = $this->crearPlantillaEtapa($tipo, $tipo === 'quiz' ? "Quiz {$numero}" : "Etapa {$numero}: {$etiquetaTipo}");
    }

    public function updatedLeccionEtapas(mixed $valor, ?string $propiedad = null): void
    {
        if ($propiedad !== null && str_ends_with($propiedad, '.tipo') && $valor === 'quiz') {
            $partes = explode('.', $propiedad);
            $idx = isset($partes[0]) && is_numeric($partes[0]) ? (int) $partes[0] : -1;
            if ($idx >= 0 && isset($this->leccion_etapas[$idx])) {
                $pregs = $this->leccion_etapas[$idx]['quiz_preguntas'] ?? [];
                if (! is_array($pregs) || $pregs === []) {
                    $this->leccion_etapas[$idx]['quiz_preguntas'] = [
                        app(ServicioBloquesMultimedia::class)->crearPlantillaPreguntaQuiz(),
                    ];
                }
                if (! isset($this->leccion_etapas[$idx]['quiz_puntos'])) {
                    $this->leccion_etapas[$idx]['quiz_puntos'] = 0;
                }
            }
        }
    }

    public function agregarPreguntaLeccionQuiz(int $indiceEtapa): void
    {
        $this->autorizarGestion();
        if (! isset($this->leccion_etapas[$indiceEtapa])) {
            return;
        }
        $actuales = is_array($this->leccion_etapas[$indiceEtapa]['quiz_preguntas'] ?? null)
            ? $this->leccion_etapas[$indiceEtapa]['quiz_preguntas']
            : [];
        $actuales[] = app(ServicioBloquesMultimedia::class)->crearPlantillaPreguntaQuiz();
        $this->leccion_etapas[$indiceEtapa]['quiz_preguntas'] = array_values($actuales);
    }

    public function quitarPreguntaLeccionQuiz(int $indiceEtapa, int $indicePregunta): void
    {
        $this->autorizarGestion();
        $actuales = is_array($this->leccion_etapas[$indiceEtapa]['quiz_preguntas'] ?? null)
            ? $this->leccion_etapas[$indiceEtapa]['quiz_preguntas']
            : [];
        if (! isset($actuales[$indicePregunta]) || count($actuales) <= 1) {
            return;
        }
        unset($actuales[$indicePregunta]);
        $this->leccion_etapas[$indiceEtapa]['quiz_preguntas'] = array_values($actuales);
    }

    public function moverEtapa(int $indice, string $direccion): void
    {
        $this->autorizarGestion();
        $destino = $direccion === 'arriba' ? $indice - 1 : $indice + 1;

        if (! isset($this->leccion_etapas[$indice], $this->leccion_etapas[$destino])) {
            return;
        }

        [$this->leccion_etapas[$indice], $this->leccion_etapas[$destino]] = [
            $this->leccion_etapas[$destino],
            $this->leccion_etapas[$indice],
        ];
        $this->leccion_etapas = array_values($this->leccion_etapas);
    }

    public function quitarEtapa(int $indice): void
    {
        $this->autorizarGestion();
        if (! isset($this->leccion_etapas[$indice])) {
            return;
        }

        $etapaId = (string) ($this->leccion_etapas[$indice]['id'] ?? '');
        unset(
            $this->leccion_etapas[$indice],
            $this->archivosEtapaImagen[$etapaId],
            $this->archivosEtapaVideo[$etapaId],
            $this->archivosEtapaEscrito[$etapaId]
        );
        $this->leccion_etapas = array_values($this->leccion_etapas);
    }

    public function guardarLeccion(ServicioMediaLecciones $servicioMedia, ServicioTemarioCurso $servicioTemario): void
    {
        $this->autorizarGestion();
        if (! $this->moduloParaLeccionId) {
            return;
        }

        $tipo = TipoContenidoLeccionEnum::tryFrom($this->leccion_tipo_contenido_id) ?? TipoContenidoLeccionEnum::ESCRITO;

        $reglas = [
            'leccion_tipo_contenido_id' => ['required', 'integer', 'in:1,2,3,4,5'],
            'leccion_titulo' => ['required', 'string', 'min:3', 'max:180'],
            'leccion_resumen' => ['nullable', 'string', 'max:300'],
            'leccion_url_video' => ['nullable', 'url:http,https', 'max:255'],
            'leccion_imagen_url' => ['nullable', 'url:http,https', 'max:255'],
            'leccion_enlace_url' => ['nullable', 'url:http,https', 'max:255'],
            'leccion_enlace_titulo' => ['nullable', 'string', 'max:180'],
            'leccion_contenido_markdown' => ['nullable', 'string'],
            'leccion_duracion_minutos' => ['required', 'integer', 'min:1', 'max:600'],
            'leccion_es_gratuita' => ['boolean'],
            'leccion_publicada' => ['boolean'],
            'leccion_comentarios_habilitados' => ['boolean'],
            'archivoImagenLeccion' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'archivoVideoLeccion' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/ogg,video/quicktime', 'max:51200'],
        ];

        $mensajes = [
            'archivoImagenLeccion.mimes' => 'La imagen debe ser JPG, PNG, WEBP o GIF (SVG no permitido).',
            'archivoImagenLeccion.max' => 'La imagen no debe superar los 5 MB.',
            'archivoVideoLeccion.mimetypes' => 'El video debe ser MP4, WEBM, OGG o MOV.',
            'archivoVideoLeccion.max' => 'El video no debe superar los 50 MB.',
            'leccion_etapas.required' => 'Agrega al menos una etapa al archivo completo.',
            'leccion_etapas.min' => 'Agrega al menos una etapa al archivo completo.',
            'archivosEtapaImagen.*.mimes' => 'Cada imagen de etapa debe ser JPG, PNG, WEBP o GIF (SVG no permitido).',
            'archivosEtapaVideo.*.mimetypes' => 'Cada video de etapa debe ser MP4, WEBM, OGG o MOV.',
        ];

        if ($tipo === TipoContenidoLeccionEnum::ETAPAS) {
            $reglas['leccion_etapas'] = ['required', 'array', 'min:1', 'max:40'];
            $reglas['leccion_etapas.*.id'] = ['nullable', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_-]+$/'];
            $reglas['leccion_etapas.*.tipo'] = ['required', 'string', 'in:escrito,imagen,video,enlace,vinculado,quiz'];
            $reglas['leccion_etapas.*.titulo'] = ['nullable', 'string', 'max:180'];
            $reglas['leccion_etapas.*.contenido'] = ['nullable', 'string', 'max:65535'];
            $reglas['leccion_etapas.*.imagen'] = ['nullable', 'string', 'max:255'];
            $reglas['leccion_etapas.*.imagen_leyenda'] = ['nullable', 'string', 'max:240'];
            $reglas['leccion_etapas.*.video_url'] = ['nullable', 'url:http,https', 'max:255'];
            $reglas['leccion_etapas.*.video_archivo'] = ['nullable', 'string', 'max:255'];
            $reglas['leccion_etapas.*.enlace_url'] = ['nullable', 'url:http,https', 'max:255'];
            $reglas['leccion_etapas.*.enlace_titulo'] = ['nullable', 'string', 'max:180'];
            $reglas['leccion_etapas.*.quiz_puntos'] = ['nullable', 'integer', 'min:0', 'max:100'];
            $reglas['leccion_etapas.*.quiz_preguntas'] = ['nullable', 'array'];
            $reglas['leccion_etapas.*.quiz_preguntas.*.enunciado'] = ['nullable', 'string', 'max:400'];
            $reglas['leccion_etapas.*.quiz_preguntas.*.opciones'] = ['nullable', 'array', 'max:6'];
            $reglas['leccion_etapas.*.quiz_preguntas.*.opciones.*'] = ['nullable', 'string', 'max:250'];
            $reglas['leccion_etapas.*.quiz_preguntas.*.indice_correcto'] = ['nullable', 'integer', 'min:0', 'max:5'];
            $reglas['archivosEtapaImagen.*'] = ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'];
            $reglas['archivosEtapaVideo.*'] = ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/ogg,video/quicktime', 'max:51200'];
        }

        $datos = $this->validate($reglas, $mensajes);

        // Validaciones específicas por tipo de contenido
        if ($tipo === TipoContenidoLeccionEnum::IMAGEN) {
            $tieneImagen = $this->archivoImagenLeccion !== null
                || trim($this->leccion_imagen_url) !== ''
                || ($this->leccion_ruta_imagen_actual !== null && $this->leccion_ruta_imagen_actual !== '');

            if (! $tieneImagen) {
                $this->addError('archivoImagenLeccion', 'Sube una imagen (JPG, PNG, WEBP, GIF) o ingresa una URL http(s) válida.');

                return;
            }
        }

        if ($tipo === TipoContenidoLeccionEnum::VIDEO) {
            $tieneVideo = $this->archivoVideoLeccion !== null
                || trim($this->leccion_url_video) !== ''
                || ($this->leccion_ruta_video_actual !== null && $this->leccion_ruta_video_actual !== '');

            if (! $tieneVideo) {
                $this->addError('archivoVideoLeccion', 'Sube un archivo de video (MP4, WEBM, OGG, MOV) o pega un link de YouTube, Vimeo u otra página de videos.');

                return;
            }
        }

        if ($tipo === TipoContenidoLeccionEnum::ENLACE && trim($this->leccion_enlace_url) === '') {
            $this->addError('leccion_enlace_url', 'Ingresa un link http(s) válido para el temario.');

            return;
        }

        $leccionExistente = $this->leccionIdEdicion !== null
            ? Leccion::query()->where('modulo_curso_id', $this->moduloParaLeccionId)->findOrFail($this->leccionIdEdicion)
            : null;
        $rutasInternasPrevias = $leccionExistente ? $servicioMedia->extraerRutasInternasLeccion($leccionExistente) : [];

        // Fase 1: Validar todas las etapas ANTES de escribir cualquier archivo en disco
        $etapasValidadas = null;
        if ($tipo === TipoContenidoLeccionEnum::ETAPAS) {
            $chequeoEtapas = app(ServicioBloquesMultimedia::class)->validarEtapasAntesDeAlmacenar(
                $this->leccion_etapas,
                $this->archivosEtapaImagen,
                $this->archivosEtapaVideo,
                $rutasInternasPrevias,
                'leccion_etapas'
            );

            if ($chequeoEtapas['errores'] !== []) {
                foreach ($chequeoEtapas['errores'] as $campo => $mensaje) {
                    $this->addError($campo, $mensaje);
                }

                return;
            }

            $etapasValidadas = $chequeoEtapas['validadas'];
        }

        // Fase 2: Almacenar archivos nuevos con registro de rollback seguro
        $archivosNuevosSubidos = [];
        $etapasProcesadas = null;
        $esEdicion = $this->leccionIdEdicion !== null;

        try {
            if ($etapasValidadas !== null) {
                $etapasProcesadas = [];
                foreach ($etapasValidadas as $etapa) {
                    $etapaId = (string) $etapa['id'];

                    if (($etapa['tipo'] ?? '') === 'quiz') {
                        $etapasProcesadas[] = [
                            'id' => $etapaId,
                            'tipo' => 'quiz',
                            'titulo' => (string) $etapa['titulo'],
                            'contenido' => (string) ($etapa['contenido'] ?? ''),
                            'imagen' => null,
                            'imagen_leyenda' => '',
                            'video_url' => null,
                            'video_archivo' => null,
                            'enlace_url' => null,
                            'enlace_titulo' => '',
                            'quiz_puntos' => max(0, min(100, (int) ($etapa['quiz_puntos'] ?? 0))),
                            'quiz_preguntas' => is_array($etapa['quiz_preguntas'] ?? null) ? $etapa['quiz_preguntas'] : [],
                        ];

                        continue;
                    }

                    $imagenEtapa = (string) ($etapa['imagen'] ?? '');
                    $videoArchivoEtapa = (string) ($etapa['video_archivo'] ?? '');

                    if (isset($this->archivosEtapaImagen[$etapaId]) && $this->archivosEtapaImagen[$etapaId]) {
                        $imagenEtapa = $servicioMedia->almacenarImagen($this->archivosEtapaImagen[$etapaId]);
                        $archivosNuevosSubidos[] = $imagenEtapa;
                    }
                    if (isset($this->archivosEtapaVideo[$etapaId]) && $this->archivosEtapaVideo[$etapaId]) {
                        $videoArchivoEtapa = $servicioMedia->almacenarVideo($this->archivosEtapaVideo[$etapaId]);
                        $archivosNuevosSubidos[] = $videoArchivoEtapa;
                    }

                    $etapasProcesadas[] = [
                        'id' => $etapaId,
                        'tipo' => (string) $etapa['tipo'],
                        'titulo' => (string) $etapa['titulo'],
                        'contenido' => (string) ($etapa['contenido'] ?? ''),
                        'imagen' => $imagenEtapa !== '' ? $imagenEtapa : null,
                        'imagen_leyenda' => (string) ($etapa['imagen_leyenda'] ?? ''),
                        'video_url' => ($etapa['video_url'] ?? '') !== '' ? (string) $etapa['video_url'] : null,
                        'video_archivo' => $videoArchivoEtapa !== '' ? $videoArchivoEtapa : null,
                        'enlace_url' => ($etapa['enlace_url'] ?? '') !== '' ? (string) $etapa['enlace_url'] : null,
                        'enlace_titulo' => (string) ($etapa['enlace_titulo'] ?? ''),
                    ];
                }
            }

            $rutaImagenFinal = $this->leccion_ruta_imagen_actual;
            if ($this->archivoImagenLeccion) {
                $rutaImagenFinal = $servicioMedia->almacenarImagen($this->archivoImagenLeccion);
                $archivosNuevosSubidos[] = $rutaImagenFinal;
            } elseif (trim($this->leccion_imagen_url) !== '') {
                $rutaImagenFinal = trim($this->leccion_imagen_url);
            } elseif ($tipo !== TipoContenidoLeccionEnum::IMAGEN) {
                $rutaImagenFinal = null;
            }

            $rutaVideoFinal = $this->leccion_ruta_video_actual;
            if ($this->archivoVideoLeccion) {
                $rutaVideoFinal = $servicioMedia->almacenarVideo($this->archivoVideoLeccion);
                $archivosNuevosSubidos[] = $rutaVideoFinal;
            } elseif ($tipo !== TipoContenidoLeccionEnum::VIDEO) {
                $rutaVideoFinal = null;
            }

            $urlVideoFinal = trim((string) ($datos['leccion_url_video'] ?? '')) !== ''
                ? trim((string) $datos['leccion_url_video'])
                : null;

            if (in_array($tipo, [TipoContenidoLeccionEnum::IMAGEN, TipoContenidoLeccionEnum::ETAPAS, TipoContenidoLeccionEnum::ENLACE], true)) {
                $urlVideoFinal = null;
            }

            $recursosFinal = null;
            if ($tipo === TipoContenidoLeccionEnum::ENLACE) {
                $recursosFinal = [
                    'enlace_url' => trim((string) $datos['leccion_enlace_url']),
                    'enlace_titulo' => trim((string) ($datos['leccion_enlace_titulo'] ?? '')),
                ];
            }

            $leccionGuardada = DB::transaction(function () use ($datos, $tipo, $rutaImagenFinal, $rutaVideoFinal, $urlVideoFinal, $recursosFinal, $etapasProcesadas, $servicioTemario): Leccion {
                $modulo = ModuloCurso::query()->findOrFail($this->moduloParaLeccionId);
                Curso::query()->whereKey($modulo->curso_id)->lockForUpdate()->firstOrFail();

                $payload = [
                    'titulo' => trim($datos['leccion_titulo']),
                    'resumen' => trim((string) ($datos['leccion_resumen'] ?? '')) !== '' ? trim((string) $datos['leccion_resumen']) : null,
                    'tipo_contenido_id' => $tipo->value,
                    'url_video' => $urlVideoFinal,
                    'ruta_imagen' => $rutaImagenFinal,
                    'ruta_video' => $rutaVideoFinal,
                    'recursos_json' => $recursosFinal,
                    'contenido_markdown' => trim((string) ($datos['leccion_contenido_markdown'] ?? '')) !== '' ? $datos['leccion_contenido_markdown'] : null,
                    'etapas_json' => $etapasProcesadas,
                    'duracion_minutos' => (int) $datos['leccion_duracion_minutos'],
                    'es_gratuita' => (bool) $datos['leccion_es_gratuita'],
                    'publicada' => (bool) $datos['leccion_publicada'],
                    'comentarios_habilitados' => (bool) $datos['leccion_comentarios_habilitados'],
                ];

                $debeRecalcularProgreso = false;
                if ($this->leccionIdEdicion !== null) {
                    $leccion = Leccion::query()
                        ->where('modulo_curso_id', $modulo->id)
                        ->findOrFail($this->leccionIdEdicion);
                    $debeRecalcularProgreso = (bool) $leccion->publicada !== (bool) $payload['publicada'];
                    $leccion->update($payload);
                } else {
                    $orden = ((int) Leccion::query()->where('modulo_curso_id', $modulo->id)->max('orden')) + 1;
                    $slug = $servicioTemario->generarSlugUnicoCurso($modulo->curso_id, $datos['leccion_titulo']);

                    $leccion = Leccion::query()->create(array_merge($payload, [
                        'modulo_curso_id' => $modulo->id,
                        'slug' => $slug,
                        'orden' => $orden,
                    ]));
                    $debeRecalcularProgreso = (bool) $payload['publicada'];
                }

                $servicioTemario->recalcularDuracionCurso($modulo->curso_id);
                if ($debeRecalcularProgreso) {
                    $servicioTemario->recalcularProgresoInscripcionesCurso($modulo->curso_id);
                }

                return $leccion;
            });
        } catch (Throwable $e) {
            $servicioMedia->eliminarRutasSeguras($archivosNuevosSubidos);
            throw $e;
        }

        // Fase 3: Eliminar archivos internos que dejaron de referenciarse tras el commit exitoso
        if ($rutasInternasPrevias !== []) {
            $rutasConservadas = $servicioMedia->extraerRutasInternasLeccion($leccionGuardada);
            $servicioMedia->eliminarRutasSeguras(array_values(array_diff($rutasInternasPrevias, $rutasConservadas)));
        }

        $this->mostrarModalLeccion = false;
        $this->resetearEstadoModalLeccion();
        $this->dispatch('alerta', mensaje: $esEdicion ? 'Lección actualizada correctamente.' : 'Lección agregada correctamente.', tipo: 'success');
    }

    public function eliminarLeccion(int $leccionId, ServicioTemarioCurso $servicioTemario): void
    {
        $this->autorizarGestion();

        $eliminada = $servicioTemario->eliminarLeccion($leccionId);
        ServicioAuditoria::registrar(
            'curso.leccion_eliminada',
            "Eliminó la lección '{$eliminada->titulo}'.",
            Leccion::class,
            $leccionId
        );

        $this->dispatch('alerta', mensaje: 'Lección eliminada del temario.', tipo: 'info');
    }

    public function abrirModalCrearRuta(): void
    {
        $this->autorizarGestion();
        $this->resetValidation();
        $this->rutaIdEdicion = null;
        $this->ruta_nombre = '';
        $this->ruta_slug = '';
        $this->ruta_descripcion = '';
        $this->ruta_nivel_id = NivelCursoEnum::PRINCIPIANTE->value;
        $this->ruta_cursos_ids = [];
        $this->mostrarModalRuta = true;
    }

    public function abrirModalEditarRuta(int $rutaId): void
    {
        $this->autorizarGestion();
        $ruta = RutaAprendizaje::query()->with('cursos')->findOrFail($rutaId);

        $this->resetValidation();
        $this->rutaIdEdicion = $ruta->id;
        $this->ruta_nombre = $ruta->nombre;
        $this->ruta_slug = $ruta->slug;
        $this->ruta_descripcion = (string) ($ruta->descripcion ?? '');
        $this->ruta_nivel_id = $ruta->nivel_id->value;
        $this->ruta_cursos_ids = $ruta->cursos->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->mostrarModalRuta = true;
    }

    public function guardarRuta(): void
    {
        $this->autorizarGestion();
        $this->ruta_slug = rtrim(Str::limit(Str::slug($this->ruta_slug ?: $this->ruta_nombre), 160, ''), '-');
        $esEdicion = $this->rutaIdEdicion !== null;

        $datos = $this->validate([
            'ruta_nombre' => ['required', 'string', 'min:3', 'max:160'],
            'ruta_slug' => ['required', 'string', 'max:160', Rule::unique('rutas_aprendizaje', 'slug')->ignore($this->rutaIdEdicion)],
            'ruta_descripcion' => ['nullable', 'string', 'max:1000'],
            'ruta_nivel_id' => ['required', 'integer', 'in:1,2,3'],
            'ruta_cursos_ids' => ['array'],
            'ruta_cursos_ids.*' => ['integer', 'exists:cursos,id'],
        ]);

        DB::transaction(function () use ($datos, $esEdicion): void {
            $payload = [
                'nombre' => trim($datos['ruta_nombre']),
                'slug' => $datos['ruta_slug'],
                'descripcion' => trim((string) ($datos['ruta_descripcion'] ?? '')) !== '' ? trim((string) $datos['ruta_descripcion']) : null,
                'nivel_id' => (int) $datos['ruta_nivel_id'],
            ];

            if ($esEdicion) {
                $ruta = RutaAprendizaje::query()->findOrFail($this->rutaIdEdicion);
                $ruta->update($payload);
            } else {
                $ruta = RutaAprendizaje::query()->create(array_merge($payload, [
                    'estado_id' => EstadoPublicacionEnum::PUBLICADO->value,
                    'destacada' => true,
                    'usuario_id' => Auth::id(),
                ]));
            }

            $syncData = [];
            foreach (array_values($datos['ruta_cursos_ids']) as $orden => $cursoId) {
                $syncData[(int) $cursoId] = ['orden' => $orden + 1];
            }
            $ruta->cursos()->sync($syncData);
        });

        $this->resetValidation();
        $this->mostrarModalRuta = false;
        $this->rutaIdEdicion = null;
        $this->reset(['ruta_nombre', 'ruta_slug', 'ruta_descripcion', 'ruta_cursos_ids']);
        $this->dispatch('alerta', mensaje: $esEdicion ? 'Ruta de aprendizaje actualizada.' : 'Ruta de aprendizaje creada.', tipo: 'success');
    }

    public function crearRuta(): void
    {
        $this->guardarRuta();
    }

    public function eliminarRuta(int $rutaId): void
    {
        $this->autorizarGestion();

        $ruta = RutaAprendizaje::query()->findOrFail($rutaId);
        $nombre = $ruta->nombre;
        $ruta->delete();

        ServicioAuditoria::registrar(
            'curso.ruta_eliminada',
            "Eliminó la ruta de aprendizaje '{$nombre}'.",
            RutaAprendizaje::class,
            $rutaId
        );

        $this->dispatch('alerta', mensaje: 'Ruta de aprendizaje eliminada.', tipo: 'info');
    }

    public function abrirModalEvaluacion(int $moduloId, ?int $evaluacionId = null): void
    {
        $this->autorizarGestion();
        $modulo = ModuloCurso::query()->withCount('evaluaciones')->findOrFail($moduloId);

        $this->resetValidation();
        $this->evaluacionModuloId = $modulo->id;
        $this->evaluacionIdEdicion = null;

        $evaluacion = $evaluacionId !== null
            ? EvaluacionModulo::query()->with('preguntas')->where('modulo_curso_id', $modulo->id)->findOrFail($evaluacionId)
            : null;

        if ($evaluacion) {
            $this->evaluacionIdEdicion = $evaluacion->id;
            $this->evaluacion_titulo = $evaluacion->titulo;
            $this->evaluacion_descripcion = (string) ($evaluacion->descripcion ?? '');
            $this->evaluacion_puntaje_minimo = (int) $evaluacion->puntaje_minimo;
            $this->evaluacion_obligatoria = (bool) $evaluacion->obligatoria;
            $this->evaluacion_activa = (bool) $evaluacion->activa;
            $this->evaluacion_preguntas = $evaluacion->preguntas->map(function (PreguntaEvaluacion $p): array {
                $opciones = is_array($p->opciones_json) ? array_values($p->opciones_json) : ['', '', '', ''];
                while (count($opciones) < 4) {
                    $opciones[] = '';
                }

                return [
                    'id' => $p->id,
                    'ui_key' => 'preg_'.$p->id,
                    'enunciado' => $p->enunciado,
                    'opciones' => $opciones,
                    'indice_correcto' => (int) $p->indice_correcto,
                ];
            })->all();
        } else {
            $numeroQuiz = ((int) $modulo->evaluaciones_count) + 1;
            $this->evaluacion_titulo = $numeroQuiz > 1 ? "Quiz {$numeroQuiz}: {$modulo->titulo}" : "Evaluación: {$modulo->titulo}";
            $this->evaluacion_descripcion = 'Demuestra el dominio de los conceptos clave de este módulo.';
            $this->evaluacion_puntaje_minimo = 50;
            $this->evaluacion_obligatoria = true;
            $this->evaluacion_activa = true;
            $this->evaluacion_preguntas = [
                [
                    'id' => null,
                    'ui_key' => 'preg_'.Str::lower(Str::random(8)),
                    'enunciado' => '',
                    'opciones' => ['', '', '', ''],
                    'indice_correcto' => 0,
                ],
            ];
        }

        $this->mostrarModalEvaluacion = true;
    }

    public function agregarPreguntaEvaluacion(): void
    {
        $this->autorizarGestion();
        $this->evaluacion_preguntas[] = [
            'id' => null,
            'ui_key' => 'preg_'.Str::lower(Str::random(8)),
            'enunciado' => '',
            'opciones' => ['', '', '', ''],
            'indice_correcto' => 0,
        ];
    }

    public function quitarPreguntaEvaluacion(int $indice): void
    {
        $this->autorizarGestion();
        if (! isset($this->evaluacion_preguntas[$indice]) || count($this->evaluacion_preguntas) <= 1) {
            return;
        }
        unset($this->evaluacion_preguntas[$indice]);
        $this->evaluacion_preguntas = array_values($this->evaluacion_preguntas);
    }

    public function guardarEvaluacion(): void
    {
        $this->autorizarGestion();
        if (! $this->evaluacionModuloId) {
            return;
        }

        $datos = $this->validate([
            'evaluacion_titulo' => ['required', 'string', 'min:3', 'max:180'],
            'evaluacion_descripcion' => ['nullable', 'string', 'max:1000'],
            'evaluacion_puntaje_minimo' => ['required', 'integer', 'min:10', 'max:100'],
            'evaluacion_obligatoria' => ['boolean'],
            'evaluacion_activa' => ['boolean'],
            'evaluacion_preguntas' => ['required', 'array', 'min:1', 'max:50'],
            'evaluacion_preguntas.*.id' => ['nullable', 'integer'],
            'evaluacion_preguntas.*.enunciado' => ['required', 'string', 'min:4', 'max:400'],
            'evaluacion_preguntas.*.opciones' => ['required', 'array', 'min:2', 'max:6'],
            'evaluacion_preguntas.*.opciones.*' => ['nullable', 'string', 'max:250'],
            'evaluacion_preguntas.*.indice_correcto' => ['required', 'integer', 'min:0', 'max:5'],
        ], [
            'evaluacion_preguntas.*.enunciado.required' => 'Cada pregunta debe tener un enunciado.',
        ]);

        $preguntasLimpias = [];
        foreach (array_values($datos['evaluacion_preguntas']) as $idx => $p) {
            $mapaOpciones = [];
            $nuevoIndiceCorrecto = null;
            $indiceOriginalCorrecto = (int) $p['indice_correcto'];

            foreach (array_values($p['opciones']) as $i => $texto) {
                $limpio = trim((string) $texto);
                if ($limpio !== '') {
                    if ($i === $indiceOriginalCorrecto) {
                        $nuevoIndiceCorrecto = count($mapaOpciones);
                    }
                    $mapaOpciones[] = $limpio;
                }
            }

            if (count($mapaOpciones) < 2) {
                $this->addError("evaluacion_preguntas.{$idx}.enunciado", 'La pregunta '.($idx + 1).' debe tener al menos 2 opciones no vacías.');

                return;
            }

            if ($nuevoIndiceCorrecto === null) {
                $this->addError("evaluacion_preguntas.{$idx}.indice_correcto", 'Selecciona una opción con texto como respuesta correcta en la pregunta '.($idx + 1).'.');

                return;
            }

            $preguntasLimpias[] = [
                'id' => isset($p['id']) && is_numeric($p['id']) ? (int) $p['id'] : null,
                'enunciado' => trim($p['enunciado']),
                'opciones_json' => $mapaOpciones,
                'indice_correcto' => $nuevoIndiceCorrecto,
                'orden' => $idx + 1,
            ];
        }

        $evalGuardada = DB::transaction(function () use ($datos, $preguntasLimpias): EvaluacionModulo {
            $modulo = ModuloCurso::query()->findOrFail($this->evaluacionModuloId);

            $payload = [
                'titulo' => trim($datos['evaluacion_titulo']),
                'descripcion' => trim((string) ($datos['evaluacion_descripcion'] ?? '')) !== '' ? trim((string) $datos['evaluacion_descripcion']) : null,
                'puntaje_minimo' => (int) $datos['evaluacion_puntaje_minimo'],
                'obligatoria' => (bool) $datos['evaluacion_obligatoria'],
                'activa' => (bool) $datos['evaluacion_activa'],
            ];

            if ($this->evaluacionIdEdicion !== null) {
                $evaluacion = EvaluacionModulo::query()
                    ->where('modulo_curso_id', $modulo->id)
                    ->findOrFail($this->evaluacionIdEdicion);
                $evaluacion->update($payload);
            } else {
                $siguienteOrden = ((int) EvaluacionModulo::query()->where('modulo_curso_id', $modulo->id)->max('orden')) + 1;
                $evaluacion = EvaluacionModulo::query()->create(array_merge($payload, [
                    'modulo_curso_id' => $modulo->id,
                    'orden' => $siguienteOrden,
                ]));
            }

            // Preservar IDs de preguntas existentes para no romper intentos en curso ni históricos
            $existentes = $evaluacion->preguntas()->get()->keyBy('id');
            $idsConservados = [];

            foreach ($preguntasLimpias as $item) {
                $pregId = $item['id'];
                unset($item['id']);

                if ($pregId !== null && $existentes->has($pregId)) {
                    $existentes->get($pregId)->update($item);
                    $idsConservados[] = $pregId;
                } else {
                    $creada = $evaluacion->preguntas()->create($item);
                    $idsConservados[] = $creada->id;
                }
            }

            if ($idsConservados !== []) {
                $evaluacion->preguntas()->whereNotIn('id', $idsConservados)->delete();
            } else {
                $evaluacion->preguntas()->delete();
            }

            return $evaluacion;
        });

        ServicioAuditoria::registrar(
            'curso.evaluacion_guardada',
            "Guardó evaluación '{$evalGuardada->titulo}' (".count($preguntasLimpias).' preguntas).',
            EvaluacionModulo::class,
            $evalGuardada->id
        );

        $this->mostrarModalEvaluacion = false;
        $this->evaluacionModuloId = null;
        $this->evaluacionIdEdicion = null;
        $this->dispatch('alerta', mensaje: 'Quiz guardado correctamente en el módulo.', tipo: 'success');
    }

    public function eliminarEvaluacion(int $evaluacionId): void
    {
        $this->autorizarGestion();

        $eval = EvaluacionModulo::query()->find($evaluacionId);
        if (! $eval) {
            return;
        }
        $evalId = $eval->id;
        $titulo = $eval->titulo;
        $eval->delete();

        if ($this->evaluacionIdEdicion === $evalId) {
            $this->mostrarModalEvaluacion = false;
            $this->evaluacionIdEdicion = null;
            $this->evaluacionModuloId = null;
        }

        ServicioAuditoria::registrar(
            'curso.evaluacion_eliminada',
            "Eliminó la evaluación '{$titulo}'.",
            EvaluacionModulo::class,
            $evalId
        );

        $this->dispatch('alerta', mensaje: 'Quiz eliminado del módulo.', tipo: 'info');
    }

    public function crearCategoria(): void
    {
        $this->autorizarGestion();

        $datos = $this->validate([
            'nuevaCategoriaNombre' => ['required', 'string', 'min:2', 'max:100'],
            'nuevaCategoriaTipo' => ['required', 'string', 'in:cursos,blog,general'],
        ]);

        $slugCategoria = rtrim(Str::limit(Str::slug($datos['nuevaCategoriaNombre']), 120, ''), '-');
        if ($slugCategoria === '') {
            $this->addError('nuevaCategoriaNombre', 'El nombre de la categoría debe contener letras o números válidos.');

            return;
        }

        $existente = CategoriaContenido::query()->where('slug', $slugCategoria)->first();
        if ($existente) {
            if ($existente->tipo !== $datos['nuevaCategoriaTipo']) {
                $this->addError('nuevaCategoriaNombre', "Ya existe una categoría con ese nombre en el ámbito '{$existente->tipo}'. Usa un nombre distinto o cámbiala a 'general'.");

                return;
            }
            $this->dispatch('alerta', mensaje: 'Esa categoría ya existía en este ámbito.', tipo: 'info');
        } else {
            try {
                CategoriaContenido::query()->create([
                    'slug' => $slugCategoria,
                    'nombre' => trim($datos['nuevaCategoriaNombre']),
                    'tipo' => $datos['nuevaCategoriaTipo'],
                    'activa' => true,
                ]);
                $this->dispatch('alerta', mensaje: 'Categoría guardada.', tipo: 'success');
            } catch (UniqueConstraintViolationException) {
                $this->addError('nuevaCategoriaNombre', 'Ya existe una categoría con ese nombre.');

                return;
            }
        }

        $this->resetValidation();
        $this->reset(['nuevaCategoriaNombre']);
    }

    public function eliminarCategoria(int $categoriaId): void
    {
        $this->autorizarGestion();

        $categoria = CategoriaContenido::query()->findOrFail($categoriaId);
        $nombre = $categoria->nombre;
        $categoria->delete();

        ServicioAuditoria::registrar(
            'curso.categoria_eliminada',
            "Eliminó la categoría '{$nombre}'.",
            CategoriaContenido::class,
            $categoriaId
        );

        $this->dispatch('alerta', mensaje: 'Categoría eliminada.', tipo: 'info');
    }

    /**
     * @return array<string, mixed>
     */
    private function crearPlantillaEtapa(string $tipo, string $titulo): array
    {
        return app(ServicioBloquesMultimedia::class)->crearPlantillaEtapa($tipo, $titulo);
    }

    private function resetearEstadoModalLeccion(): void
    {
        $this->resetValidation();
        $this->moduloParaLeccionId = null;
        $this->leccionIdEdicion = null;
        $this->leccion_tipo_contenido_id = TipoContenidoLeccionEnum::ESCRITO->value;
        $this->leccion_titulo = '';
        $this->leccion_resumen = '';
        $this->leccion_url_video = '';
        $this->leccion_imagen_url = '';
        $this->leccion_enlace_url = '';
        $this->leccion_enlace_titulo = '';
        $this->leccion_contenido_markdown = '';
        $this->leccion_duracion_minutos = 12;
        $this->leccion_es_gratuita = false;
        $this->leccion_publicada = true;
        $this->leccion_comentarios_habilitados = true;
        $this->leccion_ruta_imagen_actual = null;
        $this->leccion_ruta_video_actual = null;
        $this->archivoEscritoLeccion = null;
        $this->archivoImagenLeccion = null;
        $this->archivoVideoLeccion = null;
        $this->leccion_etapas = [];
        $this->archivosEtapaImagen = [];
        $this->archivosEtapaVideo = [];
        $this->archivosEtapaEscrito = [];
    }

    private function autorizarGestion(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('cursos.gestionar')) {
            abort(403, 'No tienes permisos para gestionar cursos y rutas.');
        }
    }

    private function autorizarSuperAdmin(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->activo || ! $usuario->esSuperAdmin()) {
            abort(403, 'Esta vista previa de certificados está reservada para el Super Administrador.');
        }
    }

    protected function autorizarSubidaArchivos(): void
    {
        $this->autorizarGestion();
    }

    public function render()
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('cursos.ver')) {
            abort(403, 'No tienes permisos para acceder al módulo de cursos.');
        }

        $termino = trim($this->busqueda);
        $terminoSeguro = addcslashes($termino, '%_\\');
        $esSuperAdmin = $usuario->activo && $usuario->esSuperAdmin();

        $consultaCursos = Curso::query()
            ->with(['categoria', 'instructor'])
            ->withCount(['modulos', 'lecciones', 'inscripciones', 'certificados'])
            ->when($termino !== '', fn ($q) => $q->whereLike('titulo', "%{$terminoSeguro}%"));
        $this->aplicarOrdenamiento($consultaCursos, 'cursos.id', 'desc');
        $cursos = $consultaCursos->get();

        $todosCursosSelect = $termino !== ''
            ? Curso::query()->with('instructor')->latest('id')->get(['id', 'titulo', 'usuario_id'])
            : $cursos;

        $cursoTemario = ($this->pestana === 'temario' && $this->cursoTemarioId)
            ? Curso::query()->with(['modulos.lecciones', 'modulos.evaluaciones' => fn ($q) => $q->withCount('preguntas')])->find($this->cursoTemarioId)
            : null;

        $certificados = ($esSuperAdmin && $this->pestana === 'certificados')
            ? Certificado::query()
                ->with(['usuario', 'curso.instructor'])
                ->latest('emitido_en')
                ->limit(100)
                ->get()
            : collect();

        $certificadoModal = ($esSuperAdmin && $this->certificadoModalId)
            ? Certificado::query()->with(['usuario', 'curso.instructor'])->find($this->certificadoModalId)
            : null;

        $cursoPreviewCertificado = ($esSuperAdmin && $this->pestana === 'certificados')
            ? ($this->certificadoCursoPreviewId
                ? ($todosCursosSelect->firstWhere('id', $this->certificadoCursoPreviewId) ?? Curso::query()->with('instructor')->find($this->certificadoCursoPreviewId))
                : $todosCursosSelect->first())
            : null;

        return view('livewire.admin.gestion-cursos', [
            'cursos' => $cursos,
            'todosCursosSelect' => $todosCursosSelect,
            'cursoTemario' => $cursoTemario,
            'rutas' => RutaAprendizaje::query()->withCount('cursos')->latest('id')->get(),
            'categorias' => CategoriaContenido::query()->orderBy('tipo')->orderBy('nombre')->get(),
            'certificados' => $certificados,
            'certificadoModal' => $certificadoModal,
            'cursoPreviewCertificado' => $cursoPreviewCertificado,
            'configSitio' => ConfiguracionSitio::obtener(),
            'niveles' => NivelCursoEnum::opciones(),
            'tiposAcceso' => TipoAccesoEnum::opciones(),
            'estados' => EstadoPublicacionEnum::opciones(),
            'tiposContenidoLeccion' => TipoContenidoLeccionEnum::cases(),
            'esSuperAdmin' => $esSuperAdmin,
            'puedeGestionar' => (bool) $usuario?->tienePermiso('cursos.gestionar'),
        ]);
    }
}
