<?php

namespace App\Services;

use App\Models\Certificado;
use App\Models\Comentario;
use App\Models\Curso;
use App\Models\InscripcionCurso;
use App\Models\IntentoQuizTemario;
use App\Models\Leccion;
use App\Models\ModuloCurso;
use App\Models\ProgresoLeccion;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Servicio de dominio para mantenimiento transaccional del temario LMS
 * (slugs únicos por curso, recálculo de duraciones/progresos y borrados en cascada limpia).
 */
class ServicioTemarioCurso
{
    public function __construct(
        private readonly ServicioMediaLecciones $servicioMedia
    ) {}

    public function generarSlugUnicoCurso(int $cursoId, string $titulo, ?int $ignorarLeccionId = null): string
    {
        $slugBase = rtrim(Str::limit(Str::slug($titulo), 150, ''), '-') ?: 'leccion';
        $slug = $slugBase;
        $sufijo = 2;

        while (Leccion::query()
            ->whereHas('modulo', fn ($q) => $q->where('curso_id', $cursoId))
            ->where('slug', $slug)
            ->when($ignorarLeccionId !== null, fn ($q) => $q->where('id', '!=', $ignorarLeccionId))
            ->exists()) {
            $slug = rtrim(Str::limit($slugBase, 140, ''), '-').'-'.$sufijo;
            $sufijo++;
        }

        return $slug;
    }

    public function recalcularDuracionCurso(int $cursoId): void
    {
        $totalMinutos = (int) Leccion::query()
            ->where('publicada', true)
            ->whereHas('modulo', fn ($q) => $q->where('curso_id', $cursoId))
            ->sum('duracion_minutos');

        Curso::query()->whereKey($cursoId)->update([
            'duracion_estimada_min' => $totalMinutos,
        ]);
    }

    public function recalcularProgresoInscripcionesCurso(int $cursoId): void
    {
        DB::transaction(function () use ($cursoId): void {
            $idsPublicadas = Leccion::query()
                ->where('publicada', true)
                ->whereHas('modulo', fn ($q) => $q->where('curso_id', $cursoId))
                ->pluck('id')
                ->all();

            $total = count($idsPublicadas);

            $conteosPorUsuario = $total > 0
                ? ProgresoLeccion::query()
                    ->whereIn('leccion_id', $idsPublicadas)
                    ->where('completada', true)
                    ->selectRaw('usuario_id, COUNT(*) as hechas')
                    ->groupBy('usuario_id')
                    ->pluck('hechas', 'usuario_id')
                    ->map(static fn ($v): int => (int) $v)
                    ->all()
                : [];

            $usuariosConCertificado = Certificado::query()
                ->where('curso_id', $cursoId)
                ->pluck('usuario_id')
                ->flip()
                ->all();

            $inscripciones = InscripcionCurso::query()
                ->where('curso_id', $cursoId)
                ->lockForUpdate()
                ->get();

            $huboCambios = false;
            InscripcionCurso::withoutEvents(function () use ($inscripciones, $total, $conteosPorUsuario, $usuariosConCertificado, &$huboCambios): void {
                foreach ($inscripciones as $inscripcion) {
                    $hechas = $total > 0 ? ($conteosPorUsuario[$inscripcion->usuario_id] ?? 0) : 0;

                    $porcentaje = $total === 0
                        ? 0
                        : ($hechas >= $total ? 100 : min(99, (int) round(($hechas / $total) * 100)));
                    $debeCompletarse = $total > 0 && $hechas >= $total;
                    $tieneCertificado = isset($usuariosConCertificado[$inscripcion->usuario_id]);

                    $cambios = [];
                    if ((int) $inscripcion->progreso_porcentaje !== $porcentaje) {
                        $cambios['progreso_porcentaje'] = $porcentaje;
                    }
                    if ($debeCompletarse && $inscripcion->completado_en === null) {
                        $cambios['completado_en'] = now();
                    } elseif (! $debeCompletarse && ! $tieneCertificado && $inscripcion->completado_en !== null) {
                        $cambios['completado_en'] = null;
                    }

                    if ($cambios !== []) {
                        $inscripcion->update($cambios);
                        $huboCambios = true;
                    }
                }
            });

            if ($huboCambios) {
                DB::afterCommit(static fn () => ServicioCachePlataforma::invalidarDashboard());
            }
        });
    }

    public function eliminarLeccion(int $leccionId): Leccion
    {
        $archivosAEliminar = [];
        $eliminada = null;

        DB::transaction(function () use ($leccionId, &$archivosAEliminar, &$eliminada): void {
            $leccion = Leccion::query()->with('modulo')->findOrFail($leccionId);
            $cursoId = $leccion->modulo?->curso_id;
            $archivosAEliminar = $this->servicioMedia->extraerRutasInternasLeccion($leccion);
            $eliminada = $leccion;

            $leccion->comentarios()->delete();
            $leccion->intentosQuizTemario()->delete();
            $leccion->delete();

            if ($cursoId) {
                $this->recalcularDuracionCurso($cursoId);
                $this->recalcularProgresoInscripcionesCurso($cursoId);
            }
        });

        $this->servicioMedia->eliminarRutasSeguras($archivosAEliminar);

        return $eliminada;
    }

    public function eliminarModulo(int $moduloId): ModuloCurso
    {
        $archivosAEliminar = [];
        $eliminado = null;

        DB::transaction(function () use ($moduloId, &$archivosAEliminar, &$eliminado): void {
            $modulo = ModuloCurso::query()->with('lecciones')->findOrFail($moduloId);
            $cursoId = $modulo->curso_id;
            $eliminado = $modulo;

            $leccionIds = $modulo->lecciones->pluck('id')->all();
            foreach ($modulo->lecciones as $leccion) {
                $archivosAEliminar = array_merge($archivosAEliminar, $this->servicioMedia->extraerRutasInternasLeccion($leccion));
            }

            if ($leccionIds !== []) {
                Comentario::query()
                    ->where('comentable_type', Leccion::class)
                    ->whereIn('comentable_id', $leccionIds)
                    ->delete();
                IntentoQuizTemario::query()
                    ->where('evaluable_type', Leccion::class)
                    ->whereIn('evaluable_id', $leccionIds)
                    ->delete();
            }

            $modulo->delete();

            $this->recalcularDuracionCurso($cursoId);
            $this->recalcularProgresoInscripcionesCurso($cursoId);
        });

        $this->servicioMedia->eliminarRutasSeguras($archivosAEliminar);

        return $eliminado;
    }

    public function eliminarCurso(int $cursoId): Curso
    {
        $archivosAEliminar = [];
        $eliminado = null;

        DB::transaction(function () use ($cursoId, &$archivosAEliminar, &$eliminado): void {
            $curso = Curso::query()->with('modulos.lecciones')->lockForUpdate()->findOrFail($cursoId);

            if ($curso->certificados()->exists()) {
                throw new DomainException('No se puede eliminar un curso que ya tiene certificados oficiales emitidos. Cambia su estado a Archivado.');
            }

            $eliminado = $curso;

            if ($curso->imagen_portada && ! str_starts_with($curso->imagen_portada, 'http://') && ! str_starts_with($curso->imagen_portada, 'https://')) {
                $archivosAEliminar[] = $curso->imagen_portada;
            }

            $leccionIds = [];
            foreach ($curso->modulos as $modulo) {
                foreach ($modulo->lecciones as $leccion) {
                    $leccionIds[] = $leccion->id;
                    $archivosAEliminar = array_merge($archivosAEliminar, $this->servicioMedia->extraerRutasInternasLeccion($leccion));
                }
            }

            if ($leccionIds !== []) {
                Comentario::query()
                    ->where('comentable_type', Leccion::class)
                    ->whereIn('comentable_id', $leccionIds)
                    ->delete();
                IntentoQuizTemario::query()
                    ->where('evaluable_type', Leccion::class)
                    ->whereIn('evaluable_id', $leccionIds)
                    ->delete();
            }

            $curso->delete();
        });

        $this->servicioMedia->eliminarRutasSeguras($archivosAEliminar);

        return $eliminado;
    }
}
