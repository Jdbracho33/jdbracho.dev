<?php

namespace App\Services;

use App\Enums\TipoAccesoEnum;
use App\Mail\NotificacionCertificadoEmitidoMail;
use App\Models\Certificado;
use App\Models\Curso;
use App\Models\EvaluacionModulo;
use App\Models\InscripcionCurso;
use App\Models\IntentoEvaluacion;
use App\Models\IntentoQuizTemario;
use App\Models\Leccion;
use App\Models\ProgresoLeccion;
use App\Models\Usuario;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Servicio transaccional de Academia LMS y utilidades editoriales (tiempo de lectura / TOC).
 */
class ServicioAcademia
{
    public function puedeAccederCurso(?Usuario $usuario, Curso $curso): bool
    {
        if ($usuario !== null && ! $usuario->activo) {
            return false;
        }

        if (! $curso->estaPublicado()) {
            return $usuario !== null
                && $usuario->activo
                && ($usuario->esEquipoEditorialActivo() || $usuario->tienePermiso('cursos.gestionar'));
        }

        if ($curso->tipo_acceso_id !== TipoAccesoEnum::PAGO) {
            return true;
        }

        if ($usuario === null) {
            return false;
        }

        if ($usuario->esEquipoEditorialActivo() || $usuario->tienePermiso('cursos.acceder_premium')) {
            return true;
        }

        return InscripcionCurso::query()
            ->where('usuario_id', $usuario->id)
            ->where('curso_id', $curso->id)
            ->exists();
    }

    public function inscribir(Usuario $usuario, Curso $curso): InscripcionCurso
    {
        if (! $usuario->activo || ! $this->puedeAccederCurso($usuario, $curso)) {
            throw new DomainException('No tienes autorización activa para inscribirte en este curso.');
        }

        return DB::transaction(function () use ($usuario, $curso): InscripcionCurso {
            try {
                return InscripcionCurso::query()->firstOrCreate(
                    [
                        'usuario_id' => $usuario->id,
                        'curso_id' => $curso->id,
                    ],
                    [
                        'progreso_porcentaje' => 0,
                        'completado_en' => null,
                    ]
                );
            } catch (UniqueConstraintViolationException) {
                return InscripcionCurso::query()
                    ->where('usuario_id', $usuario->id)
                    ->where('curso_id', $curso->id)
                    ->firstOrFail();
            }
        });
    }

    /**
     * Marca o desmarca una lección como completada, recalcula el porcentaje real del curso
     * y emite automáticamente el certificado UUID cuando el progreso alcanza el 100 %.
     *
     * @return array{inscripcion: InscripcionCurso, certificado: ?Certificado, completada: bool}
     */
    public function alternarLeccionCompletada(Usuario $usuario, Curso $curso, Leccion $leccion): array
    {
        if (! $this->puedeAccederCurso($usuario, $curso)) {
            throw new DomainException('No tienes autorización activa para acceder a este curso.');
        }

        return DB::transaction(function () use ($usuario, $curso, $leccion): array {
            $pertenece = Leccion::query()
                ->whereKey($leccion->id)
                ->where('publicada', true)
                ->whereHas('modulo', fn ($q) => $q->where('curso_id', $curso->id))
                ->exists();

            if (! $pertenece) {
                throw new DomainException('La lección indicada no pertenece a este curso o no está publicada.');
            }

            $inscripcion = $this->inscribir($usuario, $curso);
            $inscripcion = InscripcionCurso::query()
                ->whereKey($inscripcion->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existente = ProgresoLeccion::query()
                ->where('usuario_id', $usuario->id)
                ->where('leccion_id', $leccion->id)
                ->first();

            if ($existente && $existente->completada) {
                $existente->update([
                    'completada' => false,
                    'completada_en' => null,
                ]);
                $completada = false;
            } else {
                ProgresoLeccion::query()->updateOrCreate(
                    [
                        'usuario_id' => $usuario->id,
                        'leccion_id' => $leccion->id,
                    ],
                    [
                        'inscripcion_curso_id' => $inscripcion->id,
                        'completada' => true,
                        'completada_en' => now(),
                    ]
                );
                $completada = true;
            }

            $idsLeccionesCurso = $curso->lecciones()
                ->where('lecciones.publicada', true)
                ->pluck('lecciones.id')
                ->all();

            $total = count($idsLeccionesCurso);
            $hechas = $total > 0
                ? ProgresoLeccion::query()
                    ->where('usuario_id', $usuario->id)
                    ->whereIn('leccion_id', $idsLeccionesCurso)
                    ->where('completada', true)
                    ->count()
                : 0;

            $porcentaje = $total === 0
                ? 0
                : ($hechas >= $total ? 100 : min(99, (int) round(($hechas / $total) * 100)));
            $completadoTotal = $total > 0 && $hechas >= $total;

            $inscripcion->update([
                'progreso_porcentaje' => $porcentaje,
                'completado_en' => $completadoTotal ? ($inscripcion->completado_en ?? now()) : null,
            ]);

            $evaluacionesPendientes = $this->evaluacionesObligatoriasPendientes($usuario, $curso);
            $certificado = $this->emitirOConsultarCertificado(
                $usuario,
                $curso,
                $completadoTotal && $evaluacionesPendientes === 0
            );

            return [
                'inscripcion' => $inscripcion->fresh(),
                'certificado' => $certificado,
                'completada' => $completada,
                'evaluaciones_pendientes' => $evaluacionesPendientes,
            ];
        });
    }

    /**
     * Calcula el puntaje acumulado sobre 100 puntos sumando TODOS los quizzes integrados
     * en el curso (Evaluaciones de Módulo activas + Quizzes incrustados en etapas de lecciones).
     * Puntaje mínimo aprobatorio acumulado: 50 de 100 puntos.
     *
     * @return array{
     *     total_quizzes: int,
     *     quizzes_completados: int,
     *     puntos_acumulados: float,
     *     puntaje_maximo: int,
     *     puntaje_minimo: int,
     *     aprobado: bool,
     *     puntos_faltantes: float,
     *     tiene_quizzes_etapas: bool,
     *     total_modulos_obligatorios: int,
     *     por_modulo: array<int, array{peso_puntos: float, mejor_porcentaje: ?int, puntos_obtenidos: float}>
     * }
     */
    public function resumenQuizzesCurso(Usuario $usuario, Curso $curso, bool $soloObligatorias = false): array
    {
        $evalsModulo = EvaluacionModulo::query()
            ->where('activa', true)
            ->when($soloObligatorias, fn ($q) => $q->where('obligatoria', true))
            ->whereHas('modulo', fn ($q) => $q->where('curso_id', $curso->id))
            ->whereHas('preguntas')
            ->orderBy('id')
            ->get(['id', 'modulo_curso_id', 'obligatoria', 'puntaje_minimo']);

        $leccionesCurso = $curso->lecciones()
            ->where('lecciones.publicada', true)
            ->get(['lecciones.id', 'lecciones.etapas_json']);

        $itemsQuiz = [];
        $idsEvalsModulo = [];
        $totalModulosObligatorios = 0;

        foreach ($evalsModulo as $ev) {
            $idsEvalsModulo[] = $ev->id;
            if ($ev->obligatoria) {
                $totalModulosObligatorios++;
            }
            $itemsQuiz[] = [
                'clave' => 'mod_'.$ev->id,
                'origen' => 'modulo',
                'eval_id' => $ev->id,
                'peso_manual' => 0,
            ];
        }

        $idsLeccionesConQuiz = [];
        $tieneQuizzesEtapas = false;
        foreach ($leccionesCurso as $lec) {
            if (! is_array($lec->etapas_json)) {
                continue;
            }
            foreach (array_values($lec->etapas_json) as $idx => $et) {
                if (! is_array($et) || ($et['tipo'] ?? '') !== 'quiz' || empty($et['quiz_preguntas'])) {
                    continue;
                }
                $tieneQuizzesEtapas = true;
                $idsLeccionesConQuiz[$lec->id] = true;
                $etapaId = (string) ($et['id'] ?? 'etapa_'.($idx + 1));
                $itemsQuiz[] = [
                    'clave' => 'lec_'.$lec->id.'_'.$etapaId,
                    'origen' => 'leccion',
                    'leccion_id' => $lec->id,
                    'etapa_id' => $etapaId,
                    'peso_manual' => max(0, (int) ($et['quiz_puntos'] ?? 0)),
                ];
            }
        }

        $totalQuizzes = count($itemsQuiz);
        if ($totalQuizzes === 0) {
            return [
                'total_quizzes' => 0,
                'quizzes_completados' => 0,
                'puntos_acumulados' => 0.0,
                'puntaje_maximo' => 100,
                'puntaje_minimo' => 50,
                'aprobado' => true,
                'puntos_faltantes' => 0.0,
                'tiene_quizzes_etapas' => false,
                'total_modulos_obligatorios' => 0,
                'por_modulo' => [],
            ];
        }

        // Mejores puntajes por Evaluación de Módulo
        $mejoresModulo = $idsEvalsModulo !== []
            ? IntentoEvaluacion::query()
                ->where('usuario_id', $usuario->id)
                ->whereIn('evaluacion_modulo_id', $idsEvalsModulo)
                ->selectRaw('evaluacion_modulo_id, MAX(puntaje_porcentaje) as mejor')
                ->groupBy('evaluacion_modulo_id')
                ->pluck('mejor', 'evaluacion_modulo_id')
                ->map(static fn ($v): int => (int) $v)
                ->all()
            : [];

        // Mejores puntajes por Quizzes incrustados en etapas de lecciones
        $mejoresLeccion = [];
        if ($idsLeccionesConQuiz !== []) {
            $filas = IntentoQuizTemario::query()
                ->where('usuario_id', $usuario->id)
                ->where('evaluable_type', Leccion::class)
                ->whereIn('evaluable_id', array_keys($idsLeccionesConQuiz))
                ->selectRaw('evaluable_id, etapa_id, MAX(puntaje_porcentaje) as mejor')
                ->groupBy('evaluable_id', 'etapa_id')
                ->get();
            foreach ($filas as $f) {
                $mejoresLeccion['lec_'.$f->evaluable_id.'_'.$f->etapa_id] = (int) $f->mejor;
            }
        }

        // Calcular pesos sobre 100 pts usando la misma lógica normalizada
        $etapasSinteticas = array_map(static fn (array $it): array => [
            'id' => $it['clave'],
            'tipo' => 'quiz',
            'quiz_puntos' => $it['peso_manual'],
        ], $itemsQuiz);
        $pesos = app(ServicioBloquesMultimedia::class)->calcularPesosQuizzes($etapasSinteticas);

        $completados = 0;
        $puntosAcumuladosRaw = 0.0;
        $porModulo = [];

        foreach ($itemsQuiz as $it) {
            $clave = $it['clave'];
            $peso = (float) ($pesos[$clave] ?? 0.0);
            $mejorPct = $it['origen'] === 'modulo'
                ? ($mejoresModulo[$it['eval_id']] ?? null)
                : ($mejoresLeccion[$clave] ?? null);

            $obtenidosRaw = $mejorPct !== null ? ($peso * ($mejorPct / 100.0)) : 0.0;
            $obtenidos = $mejorPct !== null ? round($obtenidosRaw, 2) : 0.0;
            if ($mejorPct !== null) {
                $completados++;
                $puntosAcumuladosRaw += $obtenidosRaw;
            }

            if ($it['origen'] === 'modulo') {
                $porModulo[$it['eval_id']] = [
                    'peso_puntos' => $peso,
                    'mejor_porcentaje' => $mejorPct,
                    'puntos_obtenidos' => $obtenidos,
                ];
            }
        }

        $puntosAcumulados = min(100.0, round($puntosAcumuladosRaw, 1));
        $aprobado = $puntosAcumulados >= ServicioBloquesMultimedia::PUNTAJE_MINIMO_APROBACION;

        return [
            'total_quizzes' => $totalQuizzes,
            'quizzes_completados' => $completados,
            'puntos_acumulados' => $puntosAcumulados,
            'puntaje_maximo' => 100,
            'puntaje_minimo' => (int) ServicioBloquesMultimedia::PUNTAJE_MINIMO_APROBACION,
            'aprobado' => $aprobado,
            'puntos_faltantes' => $aprobado ? 0.0 : round(max(0.0, ServicioBloquesMultimedia::PUNTAJE_MINIMO_APROBACION - $puntosAcumulados), 1),
            'tiene_quizzes_etapas' => $tieneQuizzesEtapas,
            'total_modulos_obligatorios' => $totalModulosObligatorios,
            'por_modulo' => $porModulo,
        ];
    }

    /**
     * Cuenta si existen evaluaciones/quizzes pendientes para emitir certificado:
     * - Con 1 sola evaluación de módulo obligatoria (sin quizzes de etapa), respeta su puntaje_minimo configurado.
     * - Con 2+ evaluaciones obligatorias o quizzes de etapa integrados, aplica la suma acumulada >= 50 / 100 pts.
     */
    public function evaluacionesObligatoriasPendientes(Usuario $usuario, Curso $curso): int
    {
        $idsObligatorias = EvaluacionModulo::query()
            ->where('activa', true)
            ->where('obligatoria', true)
            ->whereHas('modulo', fn ($q) => $q->where('curso_id', $curso->id))
            ->whereHas('preguntas')
            ->pluck('id')
            ->all();

        $resumen = $this->resumenQuizzesCurso($usuario, $curso, true);

        if ($idsObligatorias === [] && ! $resumen['tiene_quizzes_etapas']) {
            return 0;
        }

        // Múltiples quizzes o quizzes integrados en etapas: regla acumulada 50 / 100 pts
        if (count($idsObligatorias) >= 2 || $resumen['tiene_quizzes_etapas']) {
            return $resumen['aprobado'] ? 0 : 1;
        }

        // Una sola evaluación obligatoria de módulo: respetar su puntaje mínimo individual
        $aprobadas = IntentoEvaluacion::query()
            ->where('usuario_id', $usuario->id)
            ->whereIn('evaluacion_modulo_id', $idsObligatorias)
            ->where('aprobado', true)
            ->distinct('evaluacion_modulo_id')
            ->count('evaluacion_modulo_id');

        return max(0, count($idsObligatorias) - $aprobadas);
    }

    /**
     * Emite automáticamente el certificado UUID si el curso está al 100% y los quizzes fueron aprobados.
     */
    public function verificarYEmitirCertificadoSiCorresponde(Usuario $usuario, Curso $curso): ?Certificado
    {
        if (! $this->puedeAccederCurso($usuario, $curso)) {
            throw new DomainException('No tienes autorización activa para acceder a este curso.');
        }

        return DB::transaction(function () use ($usuario, $curso): ?Certificado {
            $inscripcion = InscripcionCurso::query()
                ->where('usuario_id', $usuario->id)
                ->where('curso_id', $curso->id)
                ->lockForUpdate()
                ->first();

            $pendientes = $this->evaluacionesObligatoriasPendientes($usuario, $curso);

            return $this->emitirOConsultarCertificado(
                $usuario,
                $curso,
                $pendientes === 0 && $inscripcion !== null && $inscripcion->progreso_porcentaje >= 100
            );
        });
    }

    /**
     * Evalúa un intento de quiz del módulo, persiste el puntaje y emite el certificado UUID si corresponde.
     *
     * @param  array<int, int|string>  $respuestas  Mapa [pregunta_id => indice_elegido]
     * @return array{intento: IntentoEvaluacion, aprobado: bool, puntaje: int, correctas: int, total: int, certificado: ?Certificado, evaluaciones_pendientes: int}
     */
    public function registrarIntentoEvaluacion(
        Usuario $usuario,
        Curso $curso,
        EvaluacionModulo $evaluacion,
        array $respuestas
    ): array {
        if (! $this->puedeAccederCurso($usuario, $curso)) {
            throw new DomainException('No tienes autorización activa para acceder a este curso.');
        }

        return DB::transaction(function () use ($usuario, $curso, $evaluacion, $respuestas): array {
            $evalCargada = EvaluacionModulo::query()
                ->with(['modulo', 'preguntas'])
                ->whereKey($evaluacion->id)
                ->where('activa', true)
                ->whereHas('modulo', fn ($q) => $q->where('curso_id', $curso->id))
                ->first();

            if (! $evalCargada || $evalCargada->preguntas->isEmpty()) {
                throw new DomainException('La evaluación seleccionada no está activa o no tiene preguntas configuradas.');
            }

            $total = $evalCargada->preguntas->count();
            $correctas = 0;
            $respuestasLimpias = [];

            foreach ($evalCargada->preguntas as $pregunta) {
                $elegida = array_key_exists($pregunta->id, $respuestas) && is_numeric($respuestas[$pregunta->id])
                    ? (int) $respuestas[$pregunta->id]
                    : -1;
                $respuestasLimpias[$pregunta->id] = $elegida;
                if ($elegida === (int) $pregunta->indice_correcto) {
                    $correctas++;
                }
            }

            $puntaje = (int) round(($correctas / $total) * 100);
            $aprobado = $puntaje >= (int) $evalCargada->puntaje_minimo;

            $intento = IntentoEvaluacion::query()->create([
                'evaluacion_modulo_id' => $evalCargada->id,
                'usuario_id' => $usuario->id,
                'puntaje_porcentaje' => $puntaje,
                'aprobado' => $aprobado,
                'respuestas_json' => $respuestasLimpias,
                'completado_en' => now(),
            ]);

            $evaluacionesPendientes = $this->evaluacionesObligatoriasPendientes($usuario, $curso);
            $inscripcion = InscripcionCurso::query()
                ->where('usuario_id', $usuario->id)
                ->where('curso_id', $curso->id)
                ->lockForUpdate()
                ->first();

            $certificado = $this->emitirOConsultarCertificado(
                $usuario,
                $curso,
                $evaluacionesPendientes === 0 && $inscripcion !== null && $inscripcion->progreso_porcentaje >= 100
            );

            return [
                'intento' => $intento,
                'aprobado' => $aprobado,
                'puntaje' => $puntaje,
                'correctas' => $correctas,
                'total' => $total,
                'certificado' => $certificado,
                'evaluaciones_pendientes' => $evaluacionesPendientes,
            ];
        });
    }

    private function emitirOConsultarCertificado(Usuario $usuario, Curso $curso, bool $debeEmitir): ?Certificado
    {
        if (! $debeEmitir) {
            return Certificado::query()
                ->where('usuario_id', $usuario->id)
                ->where('curso_id', $curso->id)
                ->first();
        }

        try {
            $certificado = Certificado::query()->firstOrCreate(
                [
                    'usuario_id' => $usuario->id,
                    'curso_id' => $curso->id,
                ],
                [
                    'codigo_verificacion' => (string) Str::uuid(),
                    'emitido_en' => now(),
                ]
            );
        } catch (UniqueConstraintViolationException) {
            return Certificado::query()
                ->where('usuario_id', $usuario->id)
                ->where('curso_id', $curso->id)
                ->first();
        }

        if ($certificado->wasRecentlyCreated && filter_var($usuario->email, FILTER_VALIDATE_EMAIL)) {
            $certEmitido = $certificado;
            DB::afterCommit(static function () use ($usuario, $certEmitido): void {
                ServicioCorreoPlataforma::despachar($usuario->email, new NotificacionCertificadoEmitidoMail($certEmitido));
            });
        }

        return $certificado;
    }

    public function calcularTiempoLectura(?string $markdown): int
    {
        $textoPlano = trim(strip_tags((string) $markdown));
        $palabras = (int) preg_match_all('/[\p{L}\p{N}]+/u', $textoPlano);

        return max(1, (int) ceil($palabras / 200));
    }

    /**
     * Extrae encabezados H2/H3 de Markdown para generar tabla de contenidos navegable.
     *
     * @return list<array{nivel: int, texto: string, ancla: string}>
     */
    public function extraerTablaContenidos(?string $markdown): array
    {
        if (empty($markdown)) {
            return [];
        }

        $items = [];
        $conteoAnclas = [];
        $enBloqueCodigo = false;
        $caracterCodigo = '';
        $longitudCodigo = 0;

        foreach (preg_split('/\r\n|\r|\n/', $markdown) ?: [] as $linea) {
            if (preg_match('/^ {0,3}(`{3,}|~{3,})/', $linea, $marca)) {
                $char = $marca[1][0];
                $len = strlen($marca[1]);

                if (! $enBloqueCodigo) {
                    $enBloqueCodigo = true;
                    $caracterCodigo = $char;
                    $longitudCodigo = $len;

                    continue;
                }

                if (
                    $char === $caracterCodigo
                    && $len >= $longitudCodigo
                    && preg_match('/^ {0,3}'.preg_quote($caracterCodigo, '/').'{'.$longitudCodigo.',}\s*$/', $linea)
                ) {
                    $enBloqueCodigo = false;
                    $caracterCodigo = '';
                    $longitudCodigo = 0;

                    continue;
                }
            }

            if ($enBloqueCodigo) {
                continue;
            }

            // En CommonMark, líneas indentadas con >= 4 espacios o tab son bloques de código
            if (preg_match('/^(?: {4,}|\t)/', $linea)) {
                continue;
            }

            if (preg_match('/^ {0,3}(#{2,3})\s+(.+?)\s*#*$/', $linea, $m)) {
                $textoLimpio = $this->limpiarMarkdownInline($m[2]);
                if ($textoLimpio === '') {
                    continue;
                }

                $items[] = [
                    'nivel' => strlen($m[1]),
                    'texto' => $textoLimpio,
                    'ancla' => $this->generarAnclaUnica($textoLimpio, $conteoAnclas),
                ];
            }
        }

        return $items;
    }

    /**
     * Inyecta anclas `id` seguras en encabezados H2/H3 del HTML sanitizado para la TOC del blog.
     */
    public function agregarAnclasEncabezados(string $html): string
    {
        $conteoAnclas = [];

        return (string) preg_replace_callback('/<(h[23])(\b[^>]*)>(.*?)<\/\1>/is', function (array $m) use (&$conteoAnclas): string {
            $textoPlano = html_entity_decode(strip_tags($m[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $ancla = $this->generarAnclaUnica($textoPlano, $conteoAnclas);

            $atributos = preg_replace('/\s*\bid\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $m[2]) ?? $m[2];

            return "<{$m[1]}{$atributos} id=\"{$ancla}\">{$m[3]}</{$m[1]}>";
        }, $html);
    }

    private function limpiarMarkdownInline(string $texto): string
    {
        $partes = preg_split('/(`+[^`]*`+)/', $texto, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$texto];
        $resultado = '';

        foreach ($partes as $parte) {
            if (preg_match('/^(`+)(.*)\1$/s', $parte, $m)) {
                // Conservar literal el contenido dentro de código inline (p. ej. snake_case)
                $resultado .= $m[2];

                continue;
            }

            $limpio = preg_replace('/!\[([^\]]*)\]\([^)]*\)/', '$1', $parte) ?? $parte;
            $limpio = preg_replace('/\[([^\]]+)\]\([^)]*\)/', '$1', $limpio) ?? $limpio;
            $limpio = preg_replace('/(\*\*|__|~~|\*|_)/', '', $limpio) ?? $limpio;
            $resultado .= $limpio;
        }

        return trim(html_entity_decode($resultado, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * @param  array<string, int>  $conteoAnclas
     */
    private function generarAnclaUnica(string $textoPlano, array &$conteoAnclas): string
    {
        $base = Str::slug(trim($textoPlano));
        if ($base === '') {
            $base = 'seccion';
        }

        $conteo = ($conteoAnclas[$base] ?? 0) + 1;
        $conteoAnclas[$base] = $conteo;

        return $conteo === 1 ? $base : "{$base}-{$conteo}";
    }
}
