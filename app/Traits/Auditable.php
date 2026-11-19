<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Trait Auditable: Registra automáticamente en audit_logs cada creación,
 * actualización y eliminación de los modelos críticos del sistema.
 */
trait Auditable
{
    /**
     * ID del supervisor que autorizó la operación en caliente (override)
     */
    protected static ?int $autorizadoPorIdTemporal = null;

    /**
     * Interruptor para silenciar auditoría temporalmente (ej. seeders masivos)
     */
    protected static bool $auditoriaHabilitada = true;

    public static function setAutorizadoPorId(?int $id): void
    {
        static::$autorizadoPorIdTemporal = $id;
    }

    public static function getAutorizadoPorId(): ?int
    {
        return static::$autorizadoPorIdTemporal;
    }

    public static function activarAuditoria(): void
    {
        static::$auditoriaHabilitada = true;
    }

    public static function desactivarAuditoria(): void
    {
        static::$auditoriaHabilitada = false;
    }

    /**
     * Boot del Trait Auditable
     */
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            if (!static::$auditoriaHabilitada) {
                return;
            }
            $model->registrarEventoAuditoria('CREACION', null, $model->obtenerAtributosAuditoriaSeguros($model->getAttributes()));
        });

        static::updated(function ($model) {
            if (!static::$auditoriaHabilitada) {
                return;
            }

            $sucios = $model->getDirty();
            // Excluir ruido de timestamp y tokens
            unset($sucios['updated_at'], $sucios['remember_token'], $sucios['_token'], $sucios['token']);
            if (empty($sucios)) {
                return;
            }

            $anteriores = [];
            $nuevos = [];

            foreach ($sucios as $campo => $valorNuevo) {
                $anteriores[$campo] = $model->getOriginal($campo);
                $nuevos[$campo] = $valorNuevo;
            }

            // Almacenar únicamente el diferencial real (array_diff_assoc)
            $diffNuevos = array_diff_assoc($nuevos, $anteriores);
            if (empty($diffNuevos)) {
                return;
            }

            $diffAnteriores = array_intersect_key($anteriores, $diffNuevos);

            $model->registrarEventoAuditoria(
                'MODIFICACION',
                $model->obtenerAtributosAuditoriaSeguros($diffAnteriores),
                $model->obtenerAtributosAuditoriaSeguros($diffNuevos)
            );
        });

        static::deleted(function ($model) {
            if (!static::$auditoriaHabilitada) {
                return;
            }
            $model->registrarEventoAuditoria('ELIMINACION', $model->obtenerAtributosAuditoriaSeguros($model->getOriginal()), null);
        });
    }

    /**
     * Registra el evento en audit_logs de forma segura y tolerante
     */
    protected function registrarEventoAuditoria(string $accion, ?array $anteriores = null, ?array $nuevos = null): ?AuditLog
    {
        try {
            if (!Schema::hasTable('audit_logs')) {
                return null;
            }

            $usuarioId = Auth::id() ?? ($this->usuario_id ?? null);
            $autorizadoPorId = static::$autorizadoPorIdTemporal;

            return AuditLog::create([
                'usuario_id' => $usuarioId,
                'autorizado_por_id' => $autorizadoPorId,
                'accion' => $accion,
                'modelo' => class_basename($this),
                'registro_id' => $this->getKey(),
                'valores_anteriores' => $anteriores,
                'valores_nuevos' => $nuevos,
                'ip' => request()?->ip() ?? '127.0.0.1',
                'user_agent' => mb_substr(request()?->userAgent() ?? 'CLI/Sistema', 0, 120),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Evitar que una falla en auditoría detenga una transacción crítica en producción
            report($e);
            return null;
        }
    }

    /**
     * Método público para registrar eventos personalizados (ej. ANULACION, CAMBIO_TASA, REAPERTURA)
     */
    public function registrarAuditoriaManual(string $accion, ?array $anteriores = null, ?array $nuevos = null, ?int $autorizadoPor = null): ?AuditLog
    {
        if ($autorizadoPor !== null) {
            static::$autorizadoPorIdTemporal = $autorizadoPor;
        }

        return $this->registrarEventoAuditoria($accion, $anteriores, $nuevos);
    }

    /**
     * Oculta datos sensibles antes de serializar a JSON en la bitácora
     */
    protected function obtenerAtributosAuditoriaSeguros(array $atributos): array
    {
        $camposSensibles = ['password', 'remember_token', 'pin_autorizacion', 'two_factor_secret', 'two_factor_recovery_codes'];

        foreach ($camposSensibles as $campo) {
            if (array_key_exists($campo, $atributos)) {
                $atributos[$campo] = '********';
            }
        }

        return $atributos;
    }
}
