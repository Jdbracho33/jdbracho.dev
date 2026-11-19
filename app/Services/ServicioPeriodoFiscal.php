<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\PeriodoFiscal;
use App\Models\Usuario;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * ServicioPeriodoFiscal:
 * Controla el bloqueo duro contra transacciones en meses fiscales cerrados.
 * Garantiza que solo el Super Administrador pueda reabrir períodos bajo auditoría forense.
 */
class ServicioPeriodoFiscal
{
    /**
     * Valida si la fecha de una transacción pertenece a un período fiscal ABIERTO.
     * Lanza DomainException si el período está CERRADO.
     *
     * @throws DomainException
     */
    public static function validarFechaAbierta(CarbonInterface|string $fecha, ?Usuario $usuario = null): void
    {
        if (!Schema::hasTable('periodos_fiscales')) {
            return;
        }

        $carbonFecha = $fecha instanceof CarbonInterface ? $fecha : Carbon::parse($fecha);
        $anio = (int) $carbonFecha->year;
        $mes = (int) $carbonFecha->month;

        $periodo = PeriodoFiscal::where('anio', $anio)->where('mes', $mes)->first();

        if ($periodo && $periodo->esCerrado()) {
            throw new DomainException(
                "El período fiscal {$mes}/{$anio} se encuentra CERRADO por normativa contable y fiscal. " .
                "No se permiten inserciones, modificaciones ni anulaciones de documentos en este período."
            );
        }
    }

    /**
     * Determina de forma booleana si una fecha está en un período abierto.
     */
    public static function estaAbierto(CarbonInterface|string $fecha): bool
    {
        try {
            self::validarFechaAbierta($fecha);
            return true;
        } catch (DomainException) {
            return false;
        }
    }

    /**
     * Obtiene o crea un registro de período fiscal (por defecto ABIERTO).
     */
    public static function obtenerOCrearPeriodo(int $anio, int $mes): PeriodoFiscal
    {
        return PeriodoFiscal::firstOrCreate(
            ['anio' => $anio, 'mes' => $mes],
            ['estado' => PeriodoFiscal::ESTADO_ABIERTO]
        );
    }

    /**
     * Cierra un período fiscal mensual.
     *
     * @throws DomainException
     */
    public static function cerrarPeriodo(int $anio, int $mes, int $usuarioId, ?string $observaciones = null): PeriodoFiscal
    {
        $periodo = self::obtenerOCrearPeriodo($anio, $mes);

        if ($periodo->esCerrado()) {
            throw new DomainException("El período fiscal {$mes}/{$anio} ya se encuentra cerrado.");
        }

        $periodo->estado = PeriodoFiscal::ESTADO_CERRADO;
        $periodo->cerrado_por_id = $usuarioId;
        $periodo->fecha_cierre = now();
        $periodo->observaciones = $observaciones;
        $periodo->save();

        // Registro de Auditoría Forense
        try {
            if (Schema::hasTable('audit_logs')) {
                AuditLog::create([
                    'usuario_id' => $usuarioId,
                    'accion' => 'CIERRE_PERIODO_FISCAL',
                    'modelo' => 'PeriodoFiscal',
                    'registro_id' => $periodo->id,
                    'valores_anteriores' => ['estado' => PeriodoFiscal::ESTADO_ABIERTO],
                    'valores_nuevos' => [
                        'estado' => PeriodoFiscal::ESTADO_CERRADO,
                        'fecha_cierre' => $periodo->fecha_cierre->toDateTimeString(),
                        'observaciones' => $observaciones,
                    ],
                    'ip' => request()?->ip(),
                    'user_agent' => request()?->userAgent(),
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $periodo;
    }

    /**
     * Reapertura excepcional de un período fiscal cerrado.
     * Requiere estricta autorización del Super Administrador Supremo.
     *
     * @throws DomainException
     */
    public static function reabrirPeriodo(int $anio, int $mes, int $superAdminId, string $motivo): PeriodoFiscal
    {
        $superAdmin = Usuario::findOrFail($superAdminId);

        if (!$superAdmin->esSuperAdmin()) {
            throw new DomainException(
                "Acceso Denegado: Únicamente el Super Administrador supremo posee autorización para reabrir un período fiscal cerrado."
            );
        }

        if (trim($motivo) === '') {
            throw new DomainException("Debe especificar un motivo justificado para la reapertura del período fiscal.");
        }

        $periodo = PeriodoFiscal::where('anio', $anio)->where('mes', $mes)->first();

        if (!$periodo || !$periodo->esCerrado()) {
            throw new DomainException("El período fiscal {$mes}/{$anio} no se encuentra cerrado.");
        }

        $estadoAnterior = $periodo->estado;
        $fechaCierreAnterior = $periodo->fecha_cierre?->toDateTimeString();

        $periodo->estado = PeriodoFiscal::ESTADO_ABIERTO;
        $periodo->observaciones = ($periodo->observaciones ? $periodo->observaciones . " | " : "") .
            "Reabierto el " . now()->format('d/m/Y H:i') . " por {$superAdmin->nombre}. Motivo: {$motivo}";
        $periodo->save();

        // Auditoría Forense Inalterable
        try {
            if (Schema::hasTable('audit_logs')) {
                AuditLog::create([
                    'usuario_id' => $superAdminId,
                    'autorizado_por_id' => $superAdminId,
                    'accion' => 'REAPERTURA_PERIODO_FISCAL',
                    'modelo' => 'PeriodoFiscal',
                    'registro_id' => $periodo->id,
                    'valores_anteriores' => [
                        'estado' => $estadoAnterior,
                        'fecha_cierre' => $fechaCierreAnterior,
                    ],
                    'valores_nuevos' => [
                        'estado' => PeriodoFiscal::ESTADO_ABIERTO,
                        'motivo_reapertura' => $motivo,
                    ],
                    'ip' => request()?->ip(),
                    'user_agent' => request()?->userAgent(),
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $periodo;
    }

    /**
     * Lista los períodos fiscales ordenados cronológicamente
     */
    public static function listarPeriodos(?int $anio = null): Collection
    {
        $query = PeriodoFiscal::with('cerradoPor')->orderByDesc('anio')->orderByDesc('mes');

        if ($anio !== null) {
            $query->where('anio', $anio);
        }

        return $query->get();
    }
}
