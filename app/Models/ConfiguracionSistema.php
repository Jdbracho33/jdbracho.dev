<?php

namespace App\Models;

use App\Traits\Auditable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ConfiguracionSistema extends Model
{
    use HasFactory, Auditable;

    public const MODO_COMERCIO = 'COMERCIO';
    public const MODO_RESTAURANTE = 'RESTAURANTE';
    public const MODO_HIBRIDO = 'HIBRIDO';

    protected $table = 'configuracion_sistema';

    protected $fillable = [
        'sistema_activo',
        'mensaje_bloqueo',
        'codigo_secreto_acceso',
        'almacenamiento_maximo_mb',
        'telefono_soporte_licencia',
        'ultimo_bloqueo_en',
        'modo_tasa_cambio',
        'api_tasa_proveedor',
        'auto_actualizar_tasa',
        'ultima_sincronizacion_tasa',

        // Configuración Modular Gastronómica
        'modo_operacion',
        'porcentaje_servicio',
        'cobrar_servicio_por_defecto',
        'imprimir_comanda_cocina',

        // Parámetros Master del Distribuidor y Licenciamiento
        'limite_usuarios',
        'limite_cajas',
        'limite_sucursales',
        'limite_facturas_mes',
        'tipo_licencia',
        'fecha_emision_licencia',
        'fecha_vencimiento_licencia',
        'llave_licencia',
        'estado_licencia',
        'distribuidor_nombre',
        'distribuidor_rif',
        'distribuidor_telefono',
        'distribuidor_email',
        'distribuidor_whatsapp',
        'distribuidor_web',

        // Feature Flags por Módulo
        'modulo_pos_activo',
        'modulo_facturacion_fiscal_activo',
        'modulo_inventario_activo',
        'modulo_contabilidad_activo',
        'modulo_nomina_activo',
        'modulo_bancos_activo',
        'modulo_credito_activo',
        'modulo_boletos_activo',
    ];

    protected function casts(): array
    {
        return [
            'sistema_activo' => 'boolean',
            'almacenamiento_maximo_mb' => 'float',
            'ultimo_bloqueo_en' => 'datetime',
            'auto_actualizar_tasa' => 'boolean',
            'ultima_sincronizacion_tasa' => 'datetime',
            'limite_usuarios' => 'integer',
            'limite_cajas' => 'integer',
            'limite_sucursales' => 'integer',
            'limite_facturas_mes' => 'integer',
            'fecha_emision_licencia' => 'date',
            'fecha_vencimiento_licencia' => 'date',
            'modulo_pos_activo' => 'boolean',
            'modulo_facturacion_fiscal_activo' => 'boolean',
            'modulo_inventario_activo' => 'boolean',
            'modulo_contabilidad_activo' => 'boolean',
            'modulo_nomina_activo' => 'boolean',
            'modulo_bancos_activo' => 'boolean',
            'modulo_credito_activo' => 'boolean',
            'modulo_boletos_activo' => 'boolean',
            'porcentaje_servicio' => 'decimal:2',
            'cobrar_servicio_por_defecto' => 'boolean',
            'imprimir_comanda_cocina' => 'boolean',
        ];
    }

    /**
     * Evalúa si el sistema opera en modo Restaurante estricto
     */
    public function esModoRestaurante(): bool
    {
        return ($this->modo_operacion ?? self::MODO_COMERCIO) === self::MODO_RESTAURANTE;
    }

    /**
     * Evalúa si el sistema opera en modo Híbrido (Comercio + Restaurante)
     */
    public function esModoHibrido(): bool
    {
        return ($this->modo_operacion ?? self::MODO_COMERCIO) === self::MODO_HIBRIDO;
    }

    /**
     * Determina si las funcionalidades gastronómicas (mesas, comandas, KDS) están activas
     */
    public function soportaRestaurante(): bool
    {
        $modo = $this->modo_operacion ?? self::MODO_COMERCIO;
        return in_array($modo, [self::MODO_RESTAURANTE, self::MODO_HIBRIDO], true);
    }

    /**
     * Determina si las funcionalidades de comercio general / retail están activas
     */
    public function soportaComercio(): bool
    {
        $modo = $this->modo_operacion ?? self::MODO_COMERCIO;
        return in_array($modo, [self::MODO_COMERCIO, self::MODO_HIBRIDO], true);
    }

    private static ?self $instanciaCache = null;

    protected static function booted(): void
    {
        static::saved(function () {
            self::limpiarCache();
        });
        static::deleted(function () {
            self::limpiarCache();
        });
    }

    public static function limpiarCache(): void
    {
        self::$instanciaCache = null;
    }

    /**
     * Obtener la instancia única de configuración maestra del sistema (con memoización en memoria de petición).
     */
    public static function obtener(): self
    {
        if (self::$instanciaCache !== null) {
            return self::$instanciaCache;
        }

        return self::$instanciaCache = static::firstOrCreate([], [
            'sistema_activo' => true,
            'mensaje_bloqueo' => 'El sistema se encuentra temporalmente inactivo o suspendido por administración de licencias. Por favor comuníquese con el soporte técnico o proveedor del software para restablecer el servicio.',
            'codigo_secreto_acceso' => 'root0',
            'almacenamiento_maximo_mb' => 1024.00,
            'telefono_soporte_licencia' => '+58 414-1234567',
            'limite_usuarios' => 5,
            'limite_cajas' => 2,
            'limite_sucursales' => 1,
            'limite_facturas_mes' => 0,
            'tipo_licencia' => 'PROFESIONAL',
            'estado_licencia' => 'ACTIVA',
            'distribuidor_nombre' => 'Distribuidor Master Autorizado',
            'distribuidor_rif' => 'J-40123456-7',
            'distribuidor_telefono' => '+58 414-1234567',
            'distribuidor_whatsapp' => '+584141234567',
            'distribuidor_email' => 'soporte@distribuidor-erp.com',
            'modulo_pos_activo' => true,
            'modulo_facturacion_fiscal_activo' => true,
            'modulo_inventario_activo' => true,
            'modulo_contabilidad_activo' => true,
            'modulo_nomina_activo' => true,
            'modulo_bancos_activo' => true,
            'modulo_credito_activo' => true,
            'modulo_boletos_activo' => true,
            'modo_operacion' => self::MODO_HIBRIDO,
        ]);
    }

    /**
     * Asegura de manera defensiva que las columnas de distribución y licencia existan en la tabla.
     */
    public static function asegurarColumnasDistribuidor(): void
    {
        try {
            if (Schema::hasTable('configuracion_sistema')) {
                Schema::table('configuracion_sistema', function (\Illuminate\Database\Schema\Blueprint $table) {
                    if (!Schema::hasColumn('configuracion_sistema', 'limite_usuarios')) {
                        $table->unsignedInteger('limite_usuarios')->default(5);
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'limite_cajas')) {
                        $table->unsignedInteger('limite_cajas')->default(2);
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'limite_sucursales')) {
                        $table->unsignedInteger('limite_sucursales')->default(1);
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'limite_facturas_mes')) {
                        $table->unsignedInteger('limite_facturas_mes')->default(0);
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'tipo_licencia')) {
                        $table->string('tipo_licencia', 40)->default('PROFESIONAL');
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'fecha_emision_licencia')) {
                        $table->date('fecha_emision_licencia')->nullable();
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'fecha_vencimiento_licencia')) {
                        $table->date('fecha_vencimiento_licencia')->nullable();
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'llave_licencia')) {
                        $table->string('llave_licencia', 255)->nullable();
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'estado_licencia')) {
                        $table->string('estado_licencia', 30)->default('ACTIVA');
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_nombre')) {
                        $table->string('distribuidor_nombre', 150)->default('Distribuidor Master Autorizado');
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_rif')) {
                        $table->string('distribuidor_rif', 30)->nullable();
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_telefono')) {
                        $table->string('distribuidor_telefono', 60)->nullable();
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_email')) {
                        $table->string('distribuidor_email', 100)->nullable();
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_whatsapp')) {
                        $table->string('distribuidor_whatsapp', 60)->nullable();
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_web')) {
                        $table->string('distribuidor_web', 150)->nullable();
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'modulo_pos_activo')) {
                        $table->boolean('modulo_pos_activo')->default(true);
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'modulo_facturacion_fiscal_activo')) {
                        $table->boolean('modulo_facturacion_fiscal_activo')->default(true);
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'modulo_inventario_activo')) {
                        $table->boolean('modulo_inventario_activo')->default(true);
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'modulo_contabilidad_activo')) {
                        $table->boolean('modulo_contabilidad_activo')->default(true);
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'modulo_nomina_activo')) {
                        $table->boolean('modulo_nomina_activo')->default(true);
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'modulo_bancos_activo')) {
                        $table->boolean('modulo_bancos_activo')->default(true);
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'modulo_credito_activo')) {
                        $table->boolean('modulo_credito_activo')->default(true);
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'modulo_boletos_activo')) {
                        $table->boolean('modulo_boletos_activo')->default(true);
                    }
                });
            }
        } catch (\Throwable $e) {}
    }

    public const PLANES_USUARIOS = [
        'MONO' => 5,
        'BASICO' => 10,
        'PYME' => 20,
        'COMERCIAL' => 30,
        'CORPORATIVO' => 50,
        'ILIMITADO' => 0,
    ];

    /**
     * Límite de usuarios activos permitidos por el plan de licencia (0 = Ilimitado).
     */
    public static function limiteUsuarios(): int
    {
        return (int) (static::obtener()->limite_usuarios ?? 5);
    }

    /**
     * Cantidad actual de usuarios ACTIVOS en el sistema (excluyendo a Usuario0).
     * El licenciamiento se mide estrictamente sobre usuarios activos.
     */
    public static function totalUsuariosActivos(): int
    {
        try {
            return (int) Usuario::where('email', '!=', 'Usuario0@usuario0.com')
                ->where('activo', true)
                ->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Cantidad total de usuarios registrados en el sistema (activos e inactivos, excluyendo Usuario0).
     */
    public static function totalUsuariosRegistrados(): int
    {
        try {
            return (int) Usuario::where('email', '!=', 'Usuario0@usuario0.com')->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Cantidad actual de usuarios inactivos en el sistema.
     */
    public static function totalUsuariosInactivos(): int
    {
        try {
            return (int) Usuario::where('email', '!=', 'Usuario0@usuario0.com')
                ->where('activo', false)
                ->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Cantidad de usuarios en período de enfriamiento obligatorio de 10 días tras ser desactivados.
     */
    public static function totalUsuariosEnEnfriamiento(): int
    {
        try {
            $hace10Dias = Carbon::now()->subDays(Usuario::DIAS_ENFRIAMIENTO_DESACTIVACION);
            return (int) Usuario::where('email', '!=', 'Usuario0@usuario0.com')
                ->where('activo', false)
                ->whereNotNull('desactivado_en')
                ->where('desactivado_en', '>=', $hace10Dias)
                ->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Verificar si la licencia permite registrar o activar un usuario adicional.
     * La restricción de cupo aplica estrictamente sobre usuarios con estado ACTIVO.
     */
    public static function puedeCrearMasUsuarios(): bool
    {
        $limite = self::limiteUsuarios();
        if ($limite === 0) {
            return true; // Plan Ilimitado
        }
        return self::totalUsuariosActivos() < $limite;
    }

    /**
     * Porcentaje de ocupación del cupo de usuarios activos para barras de telemetría.
     */
    public static function porcentajeUsoUsuarios(): float
    {
        $limite = self::limiteUsuarios();
        if ($limite === 0) {
            return 0.0;
        }
        $uso = (self::totalUsuariosActivos() / $limite) * 100;
        return round(min(100.0, max(0.0, $uso)), 1);
    }

    /**
     * Verificar si la licencia del cliente se encuentra vencida.
     */
    public function estaVencida(): bool
    {
        $fecha = $this->attributes['fecha_vencimiento_licencia'] ?? null;
        if (empty($fecha)) {
            return false; // Licencia vitalicia / sin vencimiento
        }
        return Carbon::parse($fecha)->endOfDay()->isPast();
    }

    /**
     * Días restantes de vigencia de la licencia.
     */
    public function diasRestantes(): ?int
    {
        $fecha = $this->attributes['fecha_vencimiento_licencia'] ?? null;
        if (empty($fecha)) {
            return null; // Ilimitado
        }
        $dias = (int) now()->diffInDays(Carbon::parse($fecha)->endOfDay(), false);
        return max(0, $dias);
    }

    /**
     * Mutador de compatibilidad para evitar errores si se asigna estadoLicencia en camelCase.
     */
    public function setEstadoLicenciaAttribute($value): void
    {
        $this->attributes['estado_licencia'] = $value;
    }

    public function getEstadoLicenciaAttribute(): ?string
    {
        return $this->attributes['estado_licencia'] ?? 'ACTIVA';
    }

    /**
     * Accesor / Mutador de compatibilidad para plan_licencia vs tipo_licencia.
     */
    public function setPlanLicenciaAttribute($value): void
    {
        $this->attributes['tipo_licencia'] = $value;
    }

    public function getPlanLicenciaAttribute(): ?string
    {
        return $this->attributes['tipo_licencia'] ?? 'PROFESIONAL';
    }

    /**
     * Generar Llave de Activación Criptográfica Oficial para el Distribuidor.
     */
    public static function generarLlaveLicencia(string $rif, string $fechaVence, int $usuarios): string
    {
        $data = strtoupper(trim($rif)) . '|' . $fechaVence . '|' . $usuarios . '|SECRET_MASTER_DISTRIBUTOR_2026';
        $hash = strtoupper(hash('sha256', $data));
        return 'AGY-' . substr($hash, 0, 4) . '-' . substr($hash, 4, 4) . '-' . substr($hash, 8, 4) . '-' . substr($hash, 12, 4);
    }

    /**
     * Verificar si un módulo específico está habilitado por la licencia del distribuidor.
     */
    public static function moduloHabilitado(string $modulo): bool
    {
        $config = static::obtener();
        return match (strtolower($modulo)) {
            'pos' => (bool) $config->modulo_pos_activo,
            'facturacion', 'fiscal', 'seniat' => (bool) $config->modulo_facturacion_fiscal_activo,
            'inventario', 'almacen' => (bool) $config->modulo_inventario_activo,
            'contabilidad' => (bool) $config->modulo_contabilidad_activo,
            'nomina' => (bool) $config->modulo_nomina_activo,
            'bancos', 'tesoreria' => (bool) $config->modulo_bancos_activo,
            'credito', 'cxc', 'cxp' => (bool) $config->modulo_credito_activo,
            'boletos' => (bool) $config->modulo_boletos_activo,
            default => true,
        };
    }

    public static function estaActivo(): bool
    {
        $config = static::obtener();
        if ($config->estaVencida()) {
            return false;
        }
        return (bool) $config->sistema_activo;
    }

    public static function cuotaAlmacenamientoMb(): float
    {
        try {
            return (float) (static::obtener()->almacenamiento_maximo_mb ?? 1024.0);
        } catch (\Throwable $e) {
            return 1024.0;
        }
    }

    public static function modoTasaCambio(): string
    {
        try {
            $config = static::obtener();
            return $config->modo_tasa_cambio ?: 'manual';
        } catch (\Throwable $e) {
            return 'manual';
        }
    }

    public static function debeAutoActualizarTasa(): bool
    {
        try {
            $config = static::obtener();
            return (bool) $config->auto_actualizar_tasa;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Asegura de manera defensiva que las columnas de sincronización de tasa BCV existan en la tabla.
     */
    public static function asegurarColumnasTasa(): void
    {
        try {
            if (Schema::hasTable('configuracion_sistema')) {
                Schema::table('configuracion_sistema', function (\Illuminate\Database\Schema\Blueprint $table) {
                    if (!Schema::hasColumn('configuracion_sistema', 'modo_tasa_cambio')) {
                        $table->string('modo_tasa_cambio', 20)->default('manual')->after('telefono_soporte_licencia');
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'api_tasa_proveedor')) {
                        $table->string('api_tasa_proveedor', 50)->default('dolarapi')->after('modo_tasa_cambio');
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'auto_actualizar_tasa')) {
                        $table->boolean('auto_actualizar_tasa')->default(false)->after('api_tasa_proveedor');
                    }
                    if (!Schema::hasColumn('configuracion_sistema', 'ultima_sincronizacion_tasa')) {
                        $table->timestamp('ultima_sincronizacion_tasa')->nullable()->after('auto_actualizar_tasa');
                    }
                });
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('ConfiguracionSistema: Error asegurando columnas de tasa: ' . $e->getMessage());
        }
    }

    /**
     * Registrar la fecha y hora de una sincronización exitosa de la tasa de cambio oficial.
     */
    public static function marcarSincronizacionExitosa(?\DateTimeInterface $fecha = null): void
    {
        try {
            $config = static::obtener();
            $config->ultima_sincronizacion_tasa = $fecha ?? now();
            $config->save();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('ConfiguracionSistema: Error marcando sincronización exitosa: ' . $e->getMessage());
        }
    }
}
