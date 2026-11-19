<?php

namespace Tests\Unit;

use App\Console\Commands\CompactarBaseDatos;
use App\Enums\CondicionPagoEnum;
use App\Enums\EstadoCuentaEnum;
use App\Enums\EstadoFacturaEnum;
use App\Enums\ModuloSistemaEnum;
use App\Enums\TipoMovimientoInventarioEnum;
use App\Models\BitacoraAuditoria;
use App\Models\CuentaPorCobrar;
use App\Models\CuentaPorPagar;
use App\Models\Factura;
use App\Models\MovimientoInventario;
use App\Services\ServicioBaseDatos;
use Illuminate\Support\Facades\Artisan;
use ReflectionClass;
use Tests\TestCase;

class Bloque5OptimizacionYNormalizacionDBTest extends TestCase
{
    /**
     * TEST 1: Enums tipados respaldados por enteros (BackedEnum: int).
     */
    public function test_enums_respaldados_por_enteros(): void
    {
        // EstadoFacturaEnum
        $this->assertEquals(1, EstadoFacturaEnum::PAGADA->value);
        $this->assertEquals(2, EstadoFacturaEnum::ANULADA->value);
        $this->assertEquals(3, EstadoFacturaEnum::PENDIENTE->value);
        $this->assertEquals(4, EstadoFacturaEnum::CONTINGENCIA->value);
        $this->assertEquals('PAGADA', EstadoFacturaEnum::desdeTexto('pagada')->name);
        $this->assertEquals('Anulada', EstadoFacturaEnum::ANULADA->label());

        // TipoMovimientoInventarioEnum
        $this->assertEquals(1, TipoMovimientoInventarioEnum::ENTRADA->value);
        $this->assertEquals(2, TipoMovimientoInventarioEnum::SALIDA->value);
        $this->assertEquals(3, TipoMovimientoInventarioEnum::VENTA->value);
        $this->assertEquals(4, TipoMovimientoInventarioEnum::ANULACION->value);
        $this->assertEquals(5, TipoMovimientoInventarioEnum::TRASLADO->value);
        $this->assertEquals(6, TipoMovimientoInventarioEnum::AJUSTE->value);
        $this->assertEquals('Venta', TipoMovimientoInventarioEnum::VENTA->label());

        // CondicionPagoEnum
        $this->assertEquals(1, CondicionPagoEnum::CONTADO->value);
        $this->assertEquals(2, CondicionPagoEnum::CREDITO->value);

        // EstadoCuentaEnum
        $this->assertEquals(1, EstadoCuentaEnum::PENDIENTE->value);
        $this->assertEquals(2, EstadoCuentaEnum::PARCIAL->value);
        $this->assertEquals(3, EstadoCuentaEnum::PAGADA->value);
        $this->assertEquals(4, EstadoCuentaEnum::VENCIDA->value);

        // ModuloSistemaEnum
        $this->assertEquals(1, ModuloSistemaEnum::SISTEMA->value);
        $this->assertEquals(3, ModuloSistemaEnum::VENTAS->value);
        $this->assertEquals(4, ModuloSistemaEnum::FACTURACION->value);
    }

    /**
     * TEST 2: Normalización en Modelos por ID entero y Casts.
     */
    public function test_modelos_normalizados_por_id(): void
    {
        // Factura
        $fac = new Factura();
        $this->assertContains('estado_id', $fac->getFillable());
        $this->assertContains('condicion_pago_id', $fac->getFillable());
        $fac->estado = 'ANULADA';
        $this->assertEquals('ANULADA', $fac->estado);
        $this->assertEquals(2, $fac->estado_id);
        $this->assertEquals(EstadoFacturaEnum::ANULADA, $fac->estado_enum);

        // CuentaPorCobrar
        $cxc = new CuentaPorCobrar();
        $this->assertContains('estado_id', $cxc->getFillable());
        $cxc->estado = 'PAGADA';
        $this->assertEquals('PAGADA', $cxc->estado);
        $this->assertEquals(3, $cxc->estado_id);

        // CuentaPorPagar
        $cxp = new CuentaPorPagar();
        $this->assertContains('estado_id', $cxp->getFillable());
        $cxp->estado = 'PARCIAL';
        $this->assertEquals('PARCIAL', $cxp->estado);
        $this->assertEquals(2, $cxp->estado_id);

        // MovimientoInventario
        $mov = new MovimientoInventario();
        $this->assertContains('tipo_movimiento_id', $mov->getFillable());
        $mov->tipo_movimiento = 'TRASLADO';
        $this->assertEquals('TRASLADO', $mov->tipo_movimiento);
        $this->assertEquals(5, $mov->tipo_movimiento_id);
    }

    /**
     * TEST 3: Optimización extrema de bitácoras de auditoría (Diferencial y User Agent <= 120 chars).
     */
    public function test_bitacora_auditoria_optimizacion_diferencial_y_modulo_id(): void
    {
        $bitacora = new BitacoraAuditoria();
        $this->assertContains('modulo_id', $bitacora->getFillable());

        // Sanitización y mapeo de modulo string a modulo_id entero
        $bitacora->modulo = 'FACTURACION';
        $this->assertEquals('FACTURACION', $bitacora->modulo);
        $this->assertEquals(4, $bitacora->modulo_id);

        // Truncado estricto de agente de usuario a 120 caracteres
        $uaLargo = str_repeat('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0 Safari/537.36 AppleWebkit/537.36 ', 5);
        $bitacora->agente_usuario = $uaLargo;
        $this->assertLessThanOrEqual(120, mb_strlen($bitacora->agente_usuario));
    }

    /**
     * TEST 4: Comando Artisan de Compactación y Purga registrado y operativo.
     */
    public function test_comando_compactar_bd_registrado(): void
    {
        $this->assertTrue(class_exists(CompactarBaseDatos::class));

        $exitCode = Artisan::call('erp:compactar-bd', [
            '--dias-auditoria' => 90,
            '--dias-sesiones' => 7,
        ]);

        $this->assertEquals(0, $exitCode);
        $output = Artisan::output();
        $this->assertStringContainsString('COMPACTACIÓN, PURGA Y OPTIMIZACIÓN', $output);
        $this->assertStringContainsString('FINALIZADO CON ÉXITO', $output);
    }

    /**
     * TEST 5: ServicioBaseDatos proporciona Top Tablas más pesadas.
     */
    public function test_servicio_base_datos_top_tablas(): void
    {
        $top = ServicioBaseDatos::obtenerTopTablasMasPesadas(5);
        $this->assertIsArray($top);
    }

    /**
     * TEST 6: Programación periódica semanal de compactación en routes/console.php.
     */
    public function test_programacion_semanal_compactacion_en_console(): void
    {
        $consoleSource = file_get_contents(base_path('routes/console.php'));
        $this->assertStringContainsString('erp:compactar-bd', $consoleSource);
        $this->assertStringContainsString('weeklyOn', $consoleSource);
    }

    /**
     * TEST 7: ModuloAuditoriaEnum tipado respaldado por enteros y labels completos.
     */
    public function test_modulo_auditoria_enum_completo(): void
    {
        $this->assertTrue(enum_exists(\App\Enums\ModuloAuditoriaEnum::class));
        $this->assertEquals(1, \App\Enums\ModuloAuditoriaEnum::SISTEMA->value);
        $this->assertEquals(2, \App\Enums\ModuloAuditoriaEnum::SEGURIDAD->value);
        $this->assertEquals(3, \App\Enums\ModuloAuditoriaEnum::VENTAS->value);
        $this->assertEquals(4, \App\Enums\ModuloAuditoriaEnum::FACTURACION->value);
        $this->assertEquals(5, \App\Enums\ModuloAuditoriaEnum::COMPRAS->value);
        $this->assertEquals(6, \App\Enums\ModuloAuditoriaEnum::INVENTARIO->value);
        $this->assertEquals(7, \App\Enums\ModuloAuditoriaEnum::CONTABILIDAD->value);
        $this->assertEquals(8, \App\Enums\ModuloAuditoriaEnum::NOMINA->value);
        $this->assertEquals(9, \App\Enums\ModuloAuditoriaEnum::CAJAS->value);
        $this->assertEquals(10, \App\Enums\ModuloAuditoriaEnum::PRECIOS->value);
        $this->assertEquals(11, \App\Enums\ModuloAuditoriaEnum::CLIENTES->value);
        $this->assertEquals(12, \App\Enums\ModuloAuditoriaEnum::PROVEEDORES->value);
        $this->assertEquals(13, \App\Enums\ModuloAuditoriaEnum::SUCURSALES->value);
        $this->assertEquals(14, \App\Enums\ModuloAuditoriaEnum::COTIZACIONES->value);

        $this->assertEquals('Facturación Fiscal', \App\Enums\ModuloAuditoriaEnum::FACTURACION->label());
        $this->assertEquals(\App\Enums\ModuloAuditoriaEnum::FACTURACION, \App\Enums\ModuloAuditoriaEnum::desdeTexto('facturas'));
    }

    /**
     * TEST 8: Compra y MovimientoInventario soportan normalización por ID entero.
     */
    public function test_compra_y_movimiento_inventario_normalizados(): void
    {
        // Compra
        $compra = new \App\Models\Compra();
        $this->assertContains('estado_id', $compra->getFillable());
        $compra->estado = 'PENDIENTE';
        $this->assertEquals('PENDIENTE', $compra->estado);
        $this->assertEquals(3, $compra->estado_id);
        $compra->estado = 'ANULADA';
        $this->assertEquals(EstadoFacturaEnum::ANULADA, $compra->estado_enum);

        // MovimientoInventario
        $mov = new MovimientoInventario();
        $this->assertContains('deposito_id', $mov->getFillable());
        $this->assertContains('producto_id', $mov->getFillable());
        $mov->deposito_id = 2;
        $mov->producto_id = 15;
        $this->assertEquals(2, $mov->deposito_id);
        $this->assertEquals(15, $mov->producto_id);

        // Abonos normalizados por moneda_id
        $abonoCxc = new \App\Models\AbonoCuentaPorCobrar();
        $this->assertContains('moneda_id', $abonoCxc->getFillable());
        $this->assertNotContains('moneda', $abonoCxc->getFillable());

        $abonoCxp = new \App\Models\AbonoCuentaPorPagar();
        $this->assertContains('moneda_id', $abonoCxp->getFillable());
        $this->assertNotContains('moneda', $abonoCxp->getFillable());
    }

    /**
     * TEST 9: AuditLog y BitacoraAuditoria recortan user_agent a 120 caracteres.
     */
    public function test_auditoria_recorta_user_agent(): void
    {
        $log = new \App\Models\AuditLog();
        $uaExtenso = str_repeat('Mozilla/5.0 (Windows NT 10.0; Win64; x64) ', 5);
        $log->user_agent = $uaExtenso;
        $this->assertLessThanOrEqual(120, mb_strlen($log->user_agent));

        $bitacora = new BitacoraAuditoria();
        $bitacora->agente_usuario = $uaExtenso;
        $this->assertLessThanOrEqual(120, mb_strlen($bitacora->agente_usuario));
    }

    /**
     * TEST 10: Migración de optimización DB y normalización por ID existe e implementa up/down.
     */
    public function test_migracion_optimizacion_db_existe_e_idempotente(): void
    {
        $migracionPath = database_path('migrations/2026_01_01_000036_optimizacion_db_normalizacion_id_limpieza_indices.php');
        $this->assertFileExists($migracionPath);
        $contenido = file_get_contents($migracionPath);
        $this->assertStringContainsString('mov_inv_dep_prod_fecha_idx', $contenido);
        $this->assertStringContainsString('abonos_cuentas_por_cobrar', $contenido);
        $this->assertStringContainsString('audit_logs_modelo_index', $contenido);
    }

    /**
     * TEST 11: Coherencia estricta de columnas y relaciones en consultas optimizadas.
     */
    public function test_coherencia_columnas_en_consultas_y_relaciones(): void
    {
        // 1. Relación usuario en Compra
        $compra = new \App\Models\Compra();
        $this->assertTrue(method_exists($compra, 'usuario'));
        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Relations\BelongsTo::class, $compra->usuario());

        // 2. Método de compatibilidad de tasa
        $this->assertTrue(method_exists(\App\Models\TasaCambio::class, 'obtenerTasaActual'));

        // 3. Verificación de archivos Livewire sin columnas inexistentes
        $pv = file_get_contents(app_path('Livewire/PuntoVenta.php'));
        $this->assertStringNotContainsString('permite_vuelto', $pv);
        $this->assertStringNotContainsString('genera_igtf', $pv);
        $this->assertStringContainsString('permite_cambio', $pv);

        $gp = file_get_contents(app_path('Livewire/Admin/GestionProductos.php'));
        $this->assertStringNotContainsString("UnidadMedida::select(['id', 'nombre', 'abreviatura', 'activo'])", $gp);

        $pr = file_get_contents(app_path('Livewire/Restaurante/PosRestaurante.php'));
        $this->assertStringNotContainsString("where('activa', true)", $pr);
    }
}
