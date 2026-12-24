<?php

namespace App\Services;

use App\Models\Leccion;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Servicio centralizado para validar, almacenar, normalizar, calificar quizzes
 * (escala acumulada de 100 puntos con mínimo aprobatorio 50/100) y limpiar bloques
 * multimedia (escrito, foto/imagen, video, enlace, vinculado y quiz) en todos los temarios.
 */
class ServicioBloquesMultimedia
{
    /** @var list<string> */
    public const TIPOS_PERMITIDOS = ['escrito', 'imagen', 'video', 'enlace', 'vinculado', 'quiz'];

    /** @var list<string> */
    public const MODULOS_PERMITIDOS = ['portafolio', 'servicios', 'programas', 'blog', 'canal', 'cursos'];

    public const PUNTAJE_TOTAL_ESCALA = 100.0;

    public const PUNTAJE_MINIMO_APROBACION = 50.0;

    public const REGEX_RUTA_INTERNA = '#^(?:contenido-multimedia/(?:portafolio|servicios|programas|blog|canal|cursos)|cursos/lecciones)/(?:imagenes|videos)/[a-zA-Z0-9._-]+$#';

    public function __construct(
        private readonly ServicioMediaLecciones $servicioMediaLecciones
    ) {}

    public function esRutaInternaSegura(?string $ruta): bool
    {
        if (! is_string($ruta) || $ruta === '' || str_contains($ruta, '..')) {
            return false;
        }

        return (bool) preg_match(self::REGEX_RUTA_INTERNA, $ruta);
    }

    /**
     * @return list<string>
     */
    public function extraerRutasInternas(?array $etapasJson): array
    {
        if (! is_array($etapasJson)) {
            return [];
        }

        $rutas = [];
        foreach ($etapasJson as $etapa) {
            if (! is_array($etapa)) {
                continue;
            }
            foreach ([$etapa['imagen'] ?? null, $etapa['video_archivo'] ?? null] as $ruta) {
                if ($this->esRutaInternaSegura(is_string($ruta) ? $ruta : null)) {
                    $rutas[] = (string) $ruta;
                }
            }
        }

        return array_values(array_unique($rutas));
    }

    public function leerArchivoTextoSeguro(UploadedFile $archivo): string
    {
        return $this->servicioMediaLecciones->leerArchivoTextoSeguro($archivo);
    }

    public function almacenarImagen(UploadedFile $archivo, string $modulo): string
    {
        $moduloSeguro = in_array($modulo, self::MODULOS_PERMITIDOS, true) ? $modulo : 'blog';

        return (string) $archivo->store("contenido-multimedia/{$moduloSeguro}/imagenes", 'public');
    }

    public function almacenarVideo(UploadedFile $archivo, string $modulo): string
    {
        $moduloSeguro = in_array($modulo, self::MODULOS_PERMITIDOS, true) ? $modulo : 'blog';

        return (string) $archivo->store("contenido-multimedia/{$moduloSeguro}/videos", 'public');
    }

    /**
     * @param  list<string>  $rutas
     */
    public function eliminarRutasSeguras(array $rutas): void
    {
        foreach (array_unique($rutas) as $ruta) {
            if ($this->esRutaInternaSegura($ruta)) {
                Storage::disk('public')->delete($ruta);
            }
        }
    }

    /**
     * @return array{id: string, enunciado: string, opciones: list<string>, indice_correcto: int}
     */
    public function crearPlantillaPreguntaQuiz(): array
    {
        return [
            'id' => 'preg_'.Str::lower(Str::random(8)),
            'enunciado' => '',
            'opciones' => ['', '', '', ''],
            'indice_correcto' => 0,
        ];
    }

    /**
     * Crea la estructura plantilla de una etapa para el constructor administrativo.
     *
     * @return array<string, mixed>
     */
    public function crearPlantillaEtapa(string $tipo = 'escrito', string $titulo = ''): array
    {
        $tipoSeguro = in_array($tipo, self::TIPOS_PERMITIDOS, true) ? $tipo : 'escrito';

        return [
            'id' => 'etapa_'.Str::lower(Str::random(8)),
            'tipo' => $tipoSeguro,
            'titulo' => $titulo,
            'contenido' => '',
            'imagen' => '',
            'imagen_leyenda' => '',
            'video_url' => '',
            'video_archivo' => '',
            'enlace_url' => '',
            'enlace_titulo' => '',
            'quiz_puntos' => 0,
            'quiz_preguntas' => $tipoSeguro === 'quiz' ? [$this->crearPlantillaPreguntaQuiz()] : [],
        ];
    }

    /**
     * Prepara etapas almacenadas en BD para cargarlas en el formulario de edición.
     *
     * @return array<int, array<string, mixed>>
     */
    public function prepararParaFormulario(?array $etapasJson): array
    {
        if (! is_array($etapasJson) || $etapasJson === []) {
            return [];
        }

        $resultado = [];
        foreach (array_values($etapasJson) as $idx => $etapa) {
            if (! is_array($etapa)) {
                continue;
            }
            $tipo = (string) ($etapa['tipo'] ?? 'escrito');
            $tipoSeguro = in_array($tipo, self::TIPOS_PERMITIDOS, true) ? $tipo : 'escrito';

            $preguntasForm = [];
            if ($tipoSeguro === 'quiz') {
                $rawPregs = is_array($etapa['quiz_preguntas'] ?? null) ? $etapa['quiz_preguntas'] : [];
                foreach (array_values($rawPregs) as $pIdx => $p) {
                    if (! is_array($p)) {
                        continue;
                    }
                    $opciones = is_array($p['opciones'] ?? null) ? array_values(array_map('strval', $p['opciones'])) : [];
                    while (count($opciones) < 4) {
                        $opciones[] = '';
                    }
                    $preguntasForm[] = [
                        'id' => (string) ($p['id'] ?? 'preg_'.($pIdx + 1).'_'.Str::lower(Str::random(4))),
                        'enunciado' => (string) ($p['enunciado'] ?? ''),
                        'opciones' => $opciones,
                        'indice_correcto' => max(0, (int) ($p['indice_correcto'] ?? 0)),
                    ];
                }
                if ($preguntasForm === []) {
                    $preguntasForm[] = $this->crearPlantillaPreguntaQuiz();
                }
            }

            $resultado[] = [
                'id' => (string) ($etapa['id'] ?? 'etapa_'.($idx + 1).'_'.Str::lower(Str::random(4))),
                'tipo' => $tipoSeguro,
                'titulo' => (string) ($etapa['titulo'] ?? ''),
                'contenido' => (string) ($etapa['contenido'] ?? ''),
                'imagen' => (string) ($etapa['imagen'] ?? ''),
                'imagen_leyenda' => (string) ($etapa['imagen_leyenda'] ?? ''),
                'video_url' => (string) ($etapa['video_url'] ?? ''),
                'video_archivo' => (string) ($etapa['video_archivo'] ?? ''),
                'enlace_url' => (string) ($etapa['enlace_url'] ?? ''),
                'enlace_titulo' => (string) ($etapa['enlace_titulo'] ?? ''),
                'quiz_puntos' => max(0, min(100, (int) ($etapa['quiz_puntos'] ?? 0))),
                'quiz_preguntas' => $preguntasForm,
            ];
        }

        return $resultado;
    }

    /**
     * Valida todas las etapas en Fase 1 (antes de tocar disco) y retorna errores o etapas listas.
     *
     * @param  array<int, array<string, mixed>>  $etapas
     * @param  array<string, mixed>  $archivosImagen
     * @param  array<string, mixed>  $archivosVideo
     * @param  list<string>  $rutasInternasPrevias
     * @return array{errores: array<string, string>, validadas: list<array<string, mixed>>}
     */
    public function validarEtapasAntesDeAlmacenar(
        array $etapas,
        array $archivosImagen,
        array $archivosVideo,
        array $rutasInternasPrevias = [],
        string $prefijoCampo = 'etapasMultimedia'
    ): array {
        $errores = [];
        $validadas = [];
        $idsUsados = [];

        foreach (array_values($etapas) as $idx => $etapa) {
            $etapaId = trim((string) ($etapa['id'] ?? 'etapa_'.($idx + 1)));
            if ($etapaId === '' || strlen($etapaId) > 64 || in_array($etapaId, $idsUsados, true)) {
                $etapaId = 'etapa_'.Str::lower(Str::random(8));
            }
            $idsUsados[] = $etapaId;
            $tipoEtapa = (string) ($etapa['tipo'] ?? 'escrito');
            if (! in_array($tipoEtapa, self::TIPOS_PERMITIDOS, true)) {
                $errores["{$prefijoCampo}.{$idx}.tipo"] = 'Tipo de etapa no válido.';

                continue;
            }

            $contenidoEtapa = trim((string) ($etapa['contenido'] ?? ''));

            if ($tipoEtapa === 'quiz') {
                $preguntasRaw = is_array($etapa['quiz_preguntas'] ?? null) ? array_values($etapa['quiz_preguntas']) : [];
                if ($preguntasRaw === []) {
                    $errores["{$prefijoCampo}.{$idx}.titulo"] = 'El Quiz de la etapa '.($idx + 1).' debe tener al menos una pregunta.';

                    continue;
                }

                $preguntasLimpias = [];
                $huboErrorQuiz = false;
                foreach ($preguntasRaw as $pIdx => $preg) {
                    $enunciado = trim((string) ($preg['enunciado'] ?? ''));
                    if (mb_strlen($enunciado) < 4) {
                        $errores["{$prefijoCampo}.{$idx}.quiz_preguntas.{$pIdx}.enunciado"] = 'La pregunta '.($pIdx + 1).' del Quiz requiere un enunciado (mín. 4 caracteres).';
                        $huboErrorQuiz = true;

                        continue;
                    }

                    $opcionesRaw = is_array($preg['opciones'] ?? null) ? array_values($preg['opciones']) : [];
                    $indiceOriginalCorrecto = (int) ($preg['indice_correcto'] ?? 0);
                    $opcionesLimpias = [];
                    $nuevoIndiceCorrecto = null;

                    foreach ($opcionesRaw as $oIdx => $textoOp) {
                        $limpio = trim((string) $textoOp);
                        if ($limpio !== '') {
                            if ($oIdx === $indiceOriginalCorrecto) {
                                $nuevoIndiceCorrecto = count($opcionesLimpias);
                            }
                            $opcionesLimpias[] = mb_substr($limpio, 0, 250);
                        }
                    }

                    if (count($opcionesLimpias) < 2) {
                        $errores["{$prefijoCampo}.{$idx}.quiz_preguntas.{$pIdx}.enunciado"] = 'La pregunta '.($pIdx + 1).' del Quiz debe tener al menos 2 opciones con texto.';
                        $huboErrorQuiz = true;

                        continue;
                    }

                    if ($nuevoIndiceCorrecto === null) {
                        $errores["{$prefijoCampo}.{$idx}.quiz_preguntas.{$pIdx}.indice_correcto"] = 'Marca una opción con texto como respuesta correcta en la pregunta '.($pIdx + 1).'.';
                        $huboErrorQuiz = true;

                        continue;
                    }

                    $preguntasLimpias[] = [
                        'id' => (string) ($preg['id'] ?? 'preg_'.($pIdx + 1).'_'.Str::lower(Str::random(4))),
                        'enunciado' => mb_substr($enunciado, 0, 400),
                        'opciones' => $opcionesLimpias,
                        'indice_correcto' => $nuevoIndiceCorrecto,
                    ];
                }

                if ($huboErrorQuiz) {
                    continue;
                }

                $validadas[] = [
                    'id' => $etapaId,
                    'tipo' => 'quiz',
                    'titulo' => trim((string) ($etapa['titulo'] ?? '')) ?: 'Quiz '.($idx + 1),
                    'contenido' => $contenidoEtapa,
                    'imagen' => '',
                    'imagen_leyenda' => '',
                    'video_url' => '',
                    'video_archivo' => '',
                    'enlace_url' => '',
                    'enlace_titulo' => '',
                    'quiz_puntos' => max(0, min(100, (int) ($etapa['quiz_puntos'] ?? 0))),
                    'quiz_preguntas' => $preguntasLimpias,
                ];

                continue;
            }

            $imagenEtapa = trim((string) ($etapa['imagen'] ?? ''));
            $videoUrlEtapa = trim((string) ($etapa['video_url'] ?? ''));
            $videoArchivoEtapa = trim((string) ($etapa['video_archivo'] ?? ''));
            $enlaceUrlEtapa = trim((string) ($etapa['enlace_url'] ?? ''));
            $enlaceTituloEtapa = trim((string) ($etapa['enlace_titulo'] ?? ''));

            $tieneArchivoImagenNuevo = isset($archivosImagen[$etapaId]) && $archivosImagen[$etapaId] instanceof UploadedFile;
            $tieneArchivoVideoNuevo = isset($archivosVideo[$etapaId]) && $archivosVideo[$etapaId] instanceof UploadedFile;

            if ($imagenEtapa !== '') {
                if ($this->esRutaInternaSegura($imagenEtapa)) {
                    if (! in_array($imagenEtapa, $rutasInternasPrevias, true)) {
                        $errores["{$prefijoCampo}.{$idx}.imagen"] = 'La ruta de imagen interna indicada no es válida.';

                        continue;
                    }
                } elseif (! ServicioSanitizadorHtml::esUrlHttpORelativa($imagenEtapa, true) || str_starts_with($imagenEtapa, '#')) {
                    $errores["{$prefijoCampo}.{$idx}.imagen"] = 'La URL de imagen de esta etapa no es segura.';

                    continue;
                }
            }

            if ($videoUrlEtapa !== '' && ! ServicioSanitizadorHtml::esUrlHttpORelativa($videoUrlEtapa, false)) {
                $errores["{$prefijoCampo}.{$idx}.video_url"] = 'La URL de video debe ser una dirección http(s) válida y segura.';

                continue;
            }

            if ($videoArchivoEtapa !== '') {
                if (! $this->esRutaInternaSegura($videoArchivoEtapa) || ! in_array($videoArchivoEtapa, $rutasInternasPrevias, true)) {
                    $errores["{$prefijoCampo}.{$idx}.titulo"] = 'La ruta de archivo de video interna indicada no es válida.';

                    continue;
                }
            }

            if ($enlaceUrlEtapa !== '' && (str_starts_with($enlaceUrlEtapa, '#') || ! ServicioSanitizadorHtml::esUrlHttpORelativa($enlaceUrlEtapa, true))) {
                $errores["{$prefijoCampo}.{$idx}.enlace_url"] = 'El enlace debe ser una URL http(s) válida o una ruta interna segura.';

                continue;
            }

            $etapaVacia = match ($tipoEtapa) {
                'escrito' => $contenidoEtapa === '',
                'imagen' => $imagenEtapa === '' && ! $tieneArchivoImagenNuevo,
                'video' => $videoUrlEtapa === '' && $videoArchivoEtapa === '' && ! $tieneArchivoVideoNuevo,
                'enlace' => $enlaceUrlEtapa === '',
                'vinculado' => $contenidoEtapa === ''
                    && $imagenEtapa === ''
                    && ! $tieneArchivoImagenNuevo
                    && $videoUrlEtapa === ''
                    && $videoArchivoEtapa === ''
                    && ! $tieneArchivoVideoNuevo
                    && $enlaceUrlEtapa === '',
                default => true,
            };

            if ($etapaVacia) {
                $errores["{$prefijoCampo}.{$idx}.titulo"] = 'La etapa '.($idx + 1).' está vacía: agrega texto, foto, video o enlace antes de guardar.';

                continue;
            }

            $validadas[] = [
                'id' => $etapaId,
                'tipo' => $tipoEtapa,
                'titulo' => trim((string) ($etapa['titulo'] ?? '')) ?: 'Etapa '.($idx + 1),
                'contenido' => $contenidoEtapa,
                'imagen' => $imagenEtapa,
                'imagen_leyenda' => trim((string) ($etapa['imagen_leyenda'] ?? '')),
                'video_url' => $videoUrlEtapa,
                'video_archivo' => $videoArchivoEtapa,
                'enlace_url' => $enlaceUrlEtapa,
                'enlace_titulo' => $enlaceTituloEtapa,
                'quiz_puntos' => 0,
                'quiz_preguntas' => [],
            ];
        }

        return [
            'errores' => $errores,
            'validadas' => $validadas,
        ];
    }

    /**
     * Almacena archivos nuevos en Fase 2 y devuelve las etapas procesadas junto con la lista de rutas subidas (para rollback seguro).
     *
     * @param  list<array<string, mixed>>  $etapasValidadas
     * @param  array<string, mixed>  $archivosImagen
     * @param  array<string, mixed>  $archivosVideo
     * @return array{etapas: list<array<string, mixed>>|null, archivos_nuevos: list<string>}
     */
    public function persistirArchivosEtapas(
        array $etapasValidadas,
        array $archivosImagen,
        array $archivosVideo,
        string $modulo
    ): array {
        if ($etapasValidadas === []) {
            return [
                'etapas' => null,
                'archivos_nuevos' => [],
            ];
        }

        $archivosNuevos = [];
        $procesadas = [];

        try {
            foreach ($etapasValidadas as $etapa) {
                $etapaId = (string) $etapa['id'];

                if (($etapa['tipo'] ?? '') === 'quiz') {
                    $procesadas[] = [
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

                if (isset($archivosImagen[$etapaId]) && $archivosImagen[$etapaId] instanceof UploadedFile) {
                    $imagenEtapa = $this->almacenarImagen($archivosImagen[$etapaId], $modulo);
                    $archivosNuevos[] = $imagenEtapa;
                }
                if (isset($archivosVideo[$etapaId]) && $archivosVideo[$etapaId] instanceof UploadedFile) {
                    $videoArchivoEtapa = $this->almacenarVideo($archivosVideo[$etapaId], $modulo);
                    $archivosNuevos[] = $videoArchivoEtapa;
                }

                $procesadas[] = [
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
        } catch (\Throwable $e) {
            $this->eliminarRutasSeguras($archivosNuevos);
            throw new DomainException('No se pudieron almacenar los archivos multimedia: '.$e->getMessage(), 0, $e);
        }

        return [
            'etapas' => $procesadas,
            'archivos_nuevos' => $archivosNuevos,
        ];
    }

    /**
     * Calcula los pesos efectivos sobre 100 puntos de cada etapa tipo Quiz dentro de un temario.
     * Siempre suma exactamente 100.0 puntos entre todos los quizzes integrados.
     *
     * @param  array<int, array<string, mixed>>  $etapasJson
     * @return array<string, float> Mapa [etapa_id => peso_sobre_100]
     */
    public function calcularPesosQuizzes(array $etapasJson): array
    {
        $quizzes = [];
        foreach (array_values($etapasJson) as $idx => $etapa) {
            if (! is_array($etapa) || ($etapa['tipo'] ?? '') !== 'quiz') {
                continue;
            }
            $id = (string) ($etapa['id'] ?? 'etapa_'.($idx + 1));
            $puntosRaw = max(0, (int) ($etapa['quiz_puntos'] ?? 0));
            $quizzes[$id] = $puntosRaw;
        }

        $totalQuizzes = count($quizzes);
        if ($totalQuizzes === 0) {
            return [];
        }

        $manuales = array_filter($quizzes, static fn (int $p): bool => $p > 0);
        $autos = array_filter($quizzes, static fn (int $p): bool => $p === 0);
        $pesosCrudos = [];

        if ($manuales === []) {
            // Todos automáticos: distribución equitativa sobre 100
            $cadaUno = self::PUNTAJE_TOTAL_ESCALA / $totalQuizzes;
            foreach (array_keys($quizzes) as $id) {
                $pesosCrudos[$id] = $cadaUno;
            }
        } elseif ($autos === []) {
            // Todos manuales: escalar proporcionalmente a 100 pts exactos
            $sumaManual = (float) array_sum($manuales);
            foreach ($quizzes as $id => $p) {
                $pesosCrudos[$id] = ($p / $sumaManual) * self::PUNTAJE_TOTAL_ESCALA;
            }
        } else {
            // Mixto: si los manuales suman < 100, el resto se reparte entre los automáticos; si >= 100, se promedia y reescala
            $sumaManual = (float) array_sum($manuales);
            if ($sumaManual < self::PUNTAJE_TOTAL_ESCALA) {
                $restante = self::PUNTAJE_TOTAL_ESCALA - $sumaManual;
                $cadaAuto = $restante / count($autos);
                foreach ($quizzes as $id => $p) {
                    $pesosCrudos[$id] = $p > 0 ? (float) $p : $cadaAuto;
                }
            } else {
                $promedioManual = $sumaManual / count($manuales);
                $sumaTotal = $sumaManual + ($promedioManual * count($autos));
                foreach ($quizzes as $id => $p) {
                    $base = $p > 0 ? (float) $p : $promedioManual;
                    $pesosCrudos[$id] = ($base / $sumaTotal) * self::PUNTAJE_TOTAL_ESCALA;
                }
            }
        }

        // Redondeo preciso a 4 decimales asegurando suma exacta = 100.0000 incluso con decenas/cientos de quizzes
        $pesosFinales = [];
        $ids = array_keys($pesosCrudos);
        $acumulado = 0.0;
        $ultimoIdx = count($ids) - 1;

        foreach ($ids as $i => $id) {
            if ($i === $ultimoIdx) {
                $pesosFinales[$id] = round(max(0.0, self::PUNTAJE_TOTAL_ESCALA - $acumulado), 4);
            } else {
                $val = round($pesosCrudos[$id], 4);
                $pesosFinales[$id] = $val;
                $acumulado += $val;
            }
        }

        return $pesosFinales;
    }

    /**
     * Calcula el puntaje acumulado sobre 100 puntos sumando todos los quizzes del temario.
     * Mínimo aprobatorio: 50 / 100 puntos.
     *
     * @param  array<int, array<string, mixed>>|null  $etapasJson
     * @param  array<string, int|float>  $mejoresPorcentajesPorEtapa  Mapa [etapa_id => mejor_porcentaje_0_a_100]
     * @return array{
     *     total_quizzes: int,
     *     quizzes_completados: int,
     *     puntos_acumulados: float,
     *     puntaje_maximo: int,
     *     puntaje_minimo: int,
     *     aprobado: bool,
     *     puntos_faltantes: float,
     *     suma_pesos_manuales: int,
     *     detalle: array<string, array{peso_puntos: float, mejor_porcentaje: ?int, puntos_obtenidos: float, completado: bool}>
     * }
     */
    public function calcularResumenQuizzes(?array $etapasJson, array $mejoresPorcentajesPorEtapa = []): array
    {
        $etapas = is_array($etapasJson) ? $etapasJson : [];
        $pesos = $this->calcularPesosQuizzes($etapas);
        $sumaManuales = 0;

        foreach ($etapas as $et) {
            if (is_array($et) && ($et['tipo'] ?? '') === 'quiz') {
                $sumaManuales += max(0, (int) ($et['quiz_puntos'] ?? 0));
            }
        }

        $detalle = [];
        $completados = 0;
        $puntosAcumuladosRaw = 0.0;

        foreach ($pesos as $etapaId => $peso) {
            $tieneIntento = array_key_exists($etapaId, $mejoresPorcentajesPorEtapa) && $mejoresPorcentajesPorEtapa[$etapaId] !== null;
            $mejorPct = $tieneIntento ? max(0, min(100, (int) round((float) $mejoresPorcentajesPorEtapa[$etapaId]))) : null;
            $obtenidosRaw = $mejorPct !== null ? ($peso * ($mejorPct / 100.0)) : 0.0;
            $obtenidos = $mejorPct !== null ? round($obtenidosRaw, 2) : 0.0;

            if ($tieneIntento) {
                $completados++;
                $puntosAcumuladosRaw += $obtenidosRaw;
            }

            $detalle[$etapaId] = [
                'peso_puntos' => $peso,
                'mejor_porcentaje' => $mejorPct,
                'puntos_obtenidos' => $obtenidos,
                'completado' => $tieneIntento,
            ];
        }

        $puntosAcumulados = min(self::PUNTAJE_TOTAL_ESCALA, round($puntosAcumuladosRaw, 1));
        $aprobado = $pesos !== [] && $puntosAcumulados >= self::PUNTAJE_MINIMO_APROBACION;

        return [
            'total_quizzes' => count($pesos),
            'quizzes_completados' => $completados,
            'puntos_acumulados' => $puntosAcumulados,
            'puntaje_maximo' => (int) self::PUNTAJE_TOTAL_ESCALA,
            'puntaje_minimo' => (int) self::PUNTAJE_MINIMO_APROBACION,
            'aprobado' => $aprobado,
            'puntos_faltantes' => $aprobado ? 0.0 : round(max(0.0, self::PUNTAJE_MINIMO_APROBACION - $puntosAcumulados), 1),
            'suma_pesos_manuales' => $sumaManuales,
            'detalle' => $detalle,
        ];
    }

    /**
     * Califica un quiz individual en servidor (sin exponer respuestas correctas al cliente).
     *
     * @param  array<string, mixed>  $etapaQuiz
     * @param  array<string, int|string>  $respuestas  Mapa [pregunta_id => indice_elegido]
     * @return array{correctas: int, total: int, porcentaje: int, respuestas_limpias: array<string, int>}
     */
    public function calificarQuizEtapa(array $etapaQuiz, array $respuestas): array
    {
        $preguntas = is_array($etapaQuiz['quiz_preguntas'] ?? null) ? array_values($etapaQuiz['quiz_preguntas']) : [];
        $total = count($preguntas);
        if ($total === 0) {
            throw new DomainException('Este quiz no tiene preguntas configuradas.');
        }

        $correctas = 0;
        $respuestasLimpias = [];

        foreach ($preguntas as $pIdx => $preg) {
            $pregId = (string) ($preg['id'] ?? 'preg_'.($pIdx + 1));
            $elegida = array_key_exists($pregId, $respuestas) && is_numeric($respuestas[$pregId])
                ? (int) $respuestas[$pregId]
                : -1;
            $respuestasLimpias[$pregId] = $elegida;
            if ($elegida === (int) ($preg['indice_correcto'] ?? -99)) {
                $correctas++;
            }
        }

        return [
            'correctas' => $correctas,
            'total' => $total,
            'porcentaje' => (int) round(($correctas / $total) * 100),
            'respuestas_limpias' => $respuestasLimpias,
        ];
    }

    /**
     * Normaliza el JSON almacenado en cualquier modelo para renderizarlo en el visor público.
     * Por seguridad, NUNCA incluye `indice_correcto` en las preguntas públicas de los quizzes.
     *
     * @return list<array{
     *     id: string,
     *     tipo: string,
     *     titulo: string,
     *     contenido: string,
     *     imagen_url: ?string,
     *     imagen_leyenda: string,
     *     video_embed: ?string,
     *     video_archivo: ?string,
     *     video_directo: ?string,
     *     video_externo: ?string,
     *     enlace_url: ?string,
     *     enlace_titulo: string,
     *     quiz_puntos: int,
     *     quiz_peso_100: float,
     *     quiz_preguntas: list<array{id: string, enunciado: string, opciones: list<string>}>
     * }>
     */
    public function normalizarEtapas(?array $etapasJson): array
    {
        if (! is_array($etapasJson) || $etapasJson === []) {
            return [];
        }

        $pesosQuizzes = $this->calcularPesosQuizzes($etapasJson);
        $resultado = [];

        foreach (array_values($etapasJson) as $idx => $etapa) {
            if (! is_array($etapa)) {
                continue;
            }

            $id = (string) ($etapa['id'] ?? 'etapa_'.($idx + 1));
            $tipo = in_array((string) ($etapa['tipo'] ?? ''), self::TIPOS_PERMITIDOS, true)
                ? (string) $etapa['tipo']
                : 'escrito';

            $preguntasPublicas = [];
            if ($tipo === 'quiz' && is_array($etapa['quiz_preguntas'] ?? null)) {
                foreach (array_values($etapa['quiz_preguntas']) as $pIdx => $preg) {
                    if (! is_array($preg)) {
                        continue;
                    }
                    $opciones = is_array($preg['opciones'] ?? null)
                        ? array_values(array_filter(array_map('strval', $preg['opciones']), static fn (string $v): bool => trim($v) !== ''))
                        : [];
                    if ($opciones === []) {
                        continue;
                    }
                    $preguntasPublicas[] = [
                        'id' => (string) ($preg['id'] ?? 'preg_'.($pIdx + 1)),
                        'enunciado' => trim((string) ($preg['enunciado'] ?? '')),
                        'opciones' => $opciones,
                    ];
                }
            }

            $videoUrlRaw = trim((string) ($etapa['video_url'] ?? ''));
            $enlaceUrlRaw = trim((string) ($etapa['enlace_url'] ?? ''));

            $videoEmbed = ServicioSanitizadorHtml::urlVideoEmbed($videoUrlRaw)
                ?? ($tipo === 'enlace' ? ServicioSanitizadorHtml::urlVideoEmbed($enlaceUrlRaw) : null);
            $videoDirecto = ! $videoEmbed && ServicioSanitizadorHtml::esVideoDirecto($videoUrlRaw)
                ? $videoUrlRaw
                : null;
            $videoExterno = ! $videoEmbed && ! $videoDirecto && ServicioSanitizadorHtml::esUrlHttpORelativa($videoUrlRaw, false)
                ? $videoUrlRaw
                : null;
            $enlaceSeguro = ServicioSanitizadorHtml::esUrlHttpORelativa($enlaceUrlRaw, true) && ! str_starts_with($enlaceUrlRaw, '#')
                ? $enlaceUrlRaw
                : null;
            $enlaceTitulo = trim((string) ($etapa['enlace_titulo'] ?? ''));
            if ($enlaceTitulo === '' && $enlaceSeguro !== null) {
                $enlaceTitulo = (string) (parse_url($enlaceSeguro, PHP_URL_HOST) ?: 'Abrir enlace');
            }

            $resultado[] = [
                'id' => $id,
                'tipo' => $tipo,
                'titulo' => trim((string) ($etapa['titulo'] ?? '')),
                'contenido' => (string) ($etapa['contenido'] ?? ''),
                'imagen_url' => Leccion::resolverUrlPublica(is_string($etapa['imagen'] ?? null) ? $etapa['imagen'] : null),
                'imagen_leyenda' => trim((string) ($etapa['imagen_leyenda'] ?? '')),
                'video_embed' => $videoEmbed,
                'video_archivo' => Leccion::resolverUrlPublica(is_string($etapa['video_archivo'] ?? null) ? $etapa['video_archivo'] : null),
                'video_directo' => $videoDirecto,
                'video_externo' => $videoExterno,
                'enlace_url' => $enlaceSeguro,
                'enlace_titulo' => $enlaceTitulo,
                'quiz_puntos' => max(0, (int) ($etapa['quiz_puntos'] ?? 0)),
                'quiz_peso_100' => (float) ($pesosQuizzes[$id] ?? 0.0),
                'quiz_preguntas' => $preguntasPublicas,
            ];
        }

        return $resultado;
    }
}
