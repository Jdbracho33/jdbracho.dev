<?php

namespace App\Traits;

use App\Services\ServicioBloquesMultimedia;
use DomainException;

/**
 * Trait reutilizable para dotar a Portafolio, Servicios, Programas, Blog y Canal
 * del mismo constructor de bloques multimedia (foto, video, texto, enlace, vinculado)
 * que utiliza el Temario de Academia LMS.
 */
trait ConConstructorMultimedia
{
    /** @var array<int, array<string, mixed>> */
    public array $etapasMultimedia = [];

    /** @var array<string, mixed> */
    public array $archivosEtapaImagen = [];

    /** @var array<string, mixed> */
    public array $archivosEtapaVideo = [];

    /** @var array<string, mixed> */
    public array $archivosEtapaEscrito = [];

    public function agregarEtapaMultimedia(string $tipo = 'escrito'): void
    {
        $this->autorizarGestion();

        $servicio = app(ServicioBloquesMultimedia::class);
        if (! in_array($tipo, ServicioBloquesMultimedia::TIPOS_PERMITIDOS, true)) {
            $tipo = 'escrito';
        }

        $numero = count($this->etapasMultimedia) + 1;
        $etiquetaTipo = match ($tipo) {
            'imagen' => 'Foto / Imagen',
            'video' => 'Video',
            'enlace' => 'Enlace / Link',
            'vinculado' => 'Escrito + Foto / Video / Link',
            'quiz' => 'Quiz / Evaluación',
            default => 'Escrito',
        };

        $this->etapasMultimedia[] = $servicio->crearPlantillaEtapa($tipo, $tipo === 'quiz' ? "Quiz {$numero}" : "Etapa {$numero}: {$etiquetaTipo}");
    }

    public function updatedEtapasMultimedia(mixed $valor, ?string $propiedad = null): void
    {
        $this->autorizarGestion();

        if ($propiedad !== null && str_ends_with($propiedad, '.tipo') && $valor === 'quiz') {
            $partes = explode('.', $propiedad);
            $idx = isset($partes[0]) && is_numeric($partes[0]) ? (int) $partes[0] : -1;
            if ($idx >= 0 && isset($this->etapasMultimedia[$idx])) {
                $pregs = $this->etapasMultimedia[$idx]['quiz_preguntas'] ?? [];
                if (! is_array($pregs) || $pregs === []) {
                    $this->etapasMultimedia[$idx]['quiz_preguntas'] = [
                        app(ServicioBloquesMultimedia::class)->crearPlantillaPreguntaQuiz(),
                    ];
                }
                if (! isset($this->etapasMultimedia[$idx]['quiz_puntos'])) {
                    $this->etapasMultimedia[$idx]['quiz_puntos'] = 0;
                }
            }
        }
    }

    public function agregarPreguntaEtapaQuiz(int $indiceEtapa): void
    {
        $this->autorizarGestion();
        if (! isset($this->etapasMultimedia[$indiceEtapa])) {
            return;
        }
        $actuales = is_array($this->etapasMultimedia[$indiceEtapa]['quiz_preguntas'] ?? null)
            ? $this->etapasMultimedia[$indiceEtapa]['quiz_preguntas']
            : [];
        $actuales[] = app(ServicioBloquesMultimedia::class)->crearPlantillaPreguntaQuiz();
        $this->etapasMultimedia[$indiceEtapa]['quiz_preguntas'] = array_values($actuales);
    }

    public function quitarPreguntaEtapaQuiz(int $indiceEtapa, int $indicePregunta): void
    {
        $this->autorizarGestion();
        $actuales = is_array($this->etapasMultimedia[$indiceEtapa]['quiz_preguntas'] ?? null)
            ? $this->etapasMultimedia[$indiceEtapa]['quiz_preguntas']
            : [];
        if (! isset($actuales[$indicePregunta]) || count($actuales) <= 1) {
            return;
        }
        unset($actuales[$indicePregunta]);
        $this->etapasMultimedia[$indiceEtapa]['quiz_preguntas'] = array_values($actuales);
    }

    public function moverEtapaMultimedia(int $indice, string $direccion): void
    {
        $this->autorizarGestion();
        $destino = $direccion === 'arriba' ? $indice - 1 : $indice + 1;

        if (! isset($this->etapasMultimedia[$indice], $this->etapasMultimedia[$destino])) {
            return;
        }

        [$this->etapasMultimedia[$indice], $this->etapasMultimedia[$destino]] = [
            $this->etapasMultimedia[$destino],
            $this->etapasMultimedia[$indice],
        ];
        $this->etapasMultimedia = array_values($this->etapasMultimedia);
    }

    public function quitarEtapaMultimedia(int $indice): void
    {
        $this->autorizarGestion();
        if (! isset($this->etapasMultimedia[$indice])) {
            return;
        }

        $etapaId = (string) ($this->etapasMultimedia[$indice]['id'] ?? '');
        unset(
            $this->etapasMultimedia[$indice],
            $this->archivosEtapaImagen[$etapaId],
            $this->archivosEtapaVideo[$etapaId],
            $this->archivosEtapaEscrito[$etapaId]
        );
        $this->etapasMultimedia = array_values($this->etapasMultimedia);
    }

    public function updatedArchivosEtapaEscrito(mixed $archivo, string $etapaId): void
    {
        $this->autorizarGestion();

        $this->validate([
            "archivosEtapaEscrito.{$etapaId}" => ['required', 'file', 'extensions:txt,md', 'mimetypes:text/plain,text/markdown,text/x-markdown,application/octet-stream', 'max:2048'],
        ], [
            "archivosEtapaEscrito.{$etapaId}.extensions" => 'Solo se admiten archivos .txt o .md en el bloque escrito.',
            "archivosEtapaEscrito.{$etapaId}.mimetypes" => 'El archivo cargado debe ser texto plano o Markdown válido.',
        ]);

        try {
            $contenido = app(ServicioBloquesMultimedia::class)->leerArchivoTextoSeguro($archivo);
        } catch (DomainException $e) {
            unset($this->archivosEtapaEscrito[$etapaId]);
            $this->addError("archivosEtapaEscrito.{$etapaId}", $e->getMessage());

            return;
        }

        unset($this->archivosEtapaEscrito[$etapaId]);

        foreach ($this->etapasMultimedia as $idx => $etapa) {
            if (($etapa['id'] ?? '') === $etapaId) {
                $this->etapasMultimedia[$idx]['contenido'] = trim($contenido);
                break;
            }
        }

        $this->dispatch('alerta', mensaje: 'Texto del archivo cargado en el bloque multimedia.', tipo: 'info');
    }

    protected function cargarEtapasMultimedia(?array $etapas): void
    {
        $this->archivosEtapaImagen = [];
        $this->archivosEtapaVideo = [];
        $this->archivosEtapaEscrito = [];
        $this->etapasMultimedia = app(ServicioBloquesMultimedia::class)->prepararParaFormulario($etapas);
    }

    protected function resetearEtapasMultimedia(): void
    {
        $this->etapasMultimedia = [];
        $this->archivosEtapaImagen = [];
        $this->archivosEtapaVideo = [];
        $this->archivosEtapaEscrito = [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function reglasValidacionEtapasMultimedia(): array
    {
        if ($this->etapasMultimedia === []) {
            return [];
        }

        return [
            'etapasMultimedia' => ['array', 'max:40'],
            'etapasMultimedia.*.id' => ['nullable', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'etapasMultimedia.*.tipo' => ['required', 'string', 'in:escrito,imagen,video,enlace,vinculado,quiz'],
            'etapasMultimedia.*.titulo' => ['nullable', 'string', 'max:180'],
            'etapasMultimedia.*.contenido' => ['nullable', 'string', 'max:65535'],
            'etapasMultimedia.*.imagen' => ['nullable', 'string', 'max:255'],
            'etapasMultimedia.*.imagen_leyenda' => ['nullable', 'string', 'max:240'],
            'etapasMultimedia.*.video_url' => ['nullable', 'url:http,https', 'max:255'],
            'etapasMultimedia.*.video_archivo' => ['nullable', 'string', 'max:255'],
            'etapasMultimedia.*.enlace_url' => ['nullable', 'string', 'max:255'],
            'etapasMultimedia.*.enlace_titulo' => ['nullable', 'string', 'max:180'],
            'etapasMultimedia.*.quiz_puntos' => ['nullable', 'integer', 'min:0', 'max:100'],
            'etapasMultimedia.*.quiz_preguntas' => ['nullable', 'array', 'max:50'],
            'etapasMultimedia.*.quiz_preguntas.*.enunciado' => ['nullable', 'string', 'max:400'],
            'etapasMultimedia.*.quiz_preguntas.*.opciones' => ['nullable', 'array', 'max:6'],
            'etapasMultimedia.*.quiz_preguntas.*.opciones.*' => ['nullable', 'string', 'max:250'],
            'etapasMultimedia.*.quiz_preguntas.*.indice_correcto' => ['nullable', 'integer', 'min:0', 'max:5'],
            'archivosEtapaImagen.*' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'archivosEtapaVideo.*' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/ogg,video/quicktime', 'max:51200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function mensajesValidacionEtapasMultimedia(): array
    {
        return [
            'archivosEtapaImagen.*.mimes' => 'Cada imagen debe ser JPG, PNG, WEBP o GIF (SVG no permitido).',
            'archivosEtapaImagen.*.max' => 'Cada imagen no debe superar los 5 MB.',
            'archivosEtapaVideo.*.mimetypes' => 'Cada video debe ser MP4, WEBM, OGG o MOV.',
            'archivosEtapaVideo.*.max' => 'Cada video no debe superar los 50 MB.',
        ];
    }

    /**
     * Fase 1 + Fase 2 atómica: devuelve `false` si hubo errores de validación en las etapas.
     *
     * @return array{etapas: list<array<string, mixed>>|null, archivos_nuevos: list<string>, rutas_previas: list<string>}|false
     */
    protected function procesarEtapasMultimediaParaGuardar(string $modulo, ?array $etapasPrevias = null): array|false
    {
        $servicio = app(ServicioBloquesMultimedia::class);
        $rutasPrevias = $servicio->extraerRutasInternas($etapasPrevias);

        if ($this->etapasMultimedia === []) {
            return [
                'etapas' => null,
                'archivos_nuevos' => [],
                'rutas_previas' => $rutasPrevias,
            ];
        }

        $chequeo = $servicio->validarEtapasAntesDeAlmacenar(
            $this->etapasMultimedia,
            $this->archivosEtapaImagen,
            $this->archivosEtapaVideo,
            $rutasPrevias,
            'etapasMultimedia'
        );

        if ($chequeo['errores'] !== []) {
            foreach ($chequeo['errores'] as $campo => $mensaje) {
                $this->addError($campo, $mensaje);
            }

            return false;
        }

        $persistido = $servicio->persistirArchivosEtapas(
            $chequeo['validadas'],
            $this->archivosEtapaImagen,
            $this->archivosEtapaVideo,
            $modulo
        );

        return [
            'etapas' => $persistido['etapas'],
            'archivos_nuevos' => $persistido['archivos_nuevos'],
            'rutas_previas' => $rutasPrevias,
        ];
    }

    /**
     * Limpia únicamente los archivos multimedia antiguos que dejaron de usarse tras confirmar en BD.
     *
     * @param  list<string>  $rutasPrevias
     */
    protected function limpiarRutasMultimediaObsoletas(array $rutasPrevias, ?array $etapasNuevas): void
    {
        if ($rutasPrevias === []) {
            return;
        }

        $servicio = app(ServicioBloquesMultimedia::class);
        $rutasFinales = $servicio->extraerRutasInternas($etapasNuevas);
        $obsoletas = array_values(array_diff($rutasPrevias, $rutasFinales));
        $servicio->eliminarRutasSeguras($obsoletas);
    }
}
