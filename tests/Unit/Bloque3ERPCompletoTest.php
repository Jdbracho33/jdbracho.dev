<?php

namespace Tests\Unit;

use App\Livewire\Admin\GestionCobranzas;
use App\Livewire\Admin\GestionCompras;
use App\Livewire\Admin\GestionContabilidad;
use App\Livewire\Admin\GestionCotizaciones;
use App\Livewire\Admin\GestionInventario;
use App\Livewire\Admin\GestionNomina;
use App\Livewire\Admin\GestionProveedores;
use App\Livewire\PuntoVenta;
use App\Models\AbonoCuentaPorCobrar;
use App\Models\AbonoCuentaPorPagar;
use App\Models\Compra;
use App\Models\Cotizacion;
use App\Models\CuentaPorCobrar;
use App\Models\CuentaPorPagar;
use App\Models\DetalleCotizacion;
use App\Models\Proveedor;
use App\Services\ServicioCobranzas;
use App\Services\ServicioCompras;
use App\Services\ServicioNomina;
use Illuminate\Support\Facades\Route;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class Bloque3ERPCompletoTest extends TestCase
{
    /**
     * Test 1: Visor de Kárdex y Conteo Físico / Auditoría en Gestión de Inventario.
     */
    public function test_kardex_y_auditoria_inventario_poseen_metodos_y_propiedades_requeridas(): void
    {
        $reflection = new ReflectionClass(GestionInventario::class);

        $this->assertTrue($reflection->hasProperty('pestanaActiva'));
        $this->assertTrue($reflection->hasProperty('kardexProductoId'));
        $this->assertTrue($reflection->hasProperty('kardexDepositoId'));
        $this->assertTrue($reflection->hasProperty('conteosFisicos'));
        $this->assertTrue($reflection->hasProperty('motivoAuditoria'));

        $this->assertTrue($reflection->hasMethod('cambiarPestana'));
        $this->assertTrue($reflection->hasMethod('procesarAjusteAuditoria'));
        $this->assertTrue($reflection->hasMethod('getMovimientosKardexProperty'));
        $this->assertTrue($reflection->hasMethod('getProductosAuditoriaProperty'));
    }

    /**
     * Test 2: Módulo de Compras, Proveedores y CxP (Servicio, Modelos y Livewire).
     */
    public function test_modulo_compras_proveedores_y_cxp(): void
    {
        $servicioRef = new ReflectionClass(ServicioCompras::class);
        $this->assertTrue($servicioRef->hasMethod('procesarFacturaCompra'));
        $this->assertTrue($servicioRef->hasMethod('registrarAbonoProveedor'));

        // Modelos y relaciones
        $provRef = new ReflectionClass(Proveedor::class);
        $this->assertTrue($provRef->hasMethod('cuentasPorPagar'));
        $this->assertTrue($provRef->hasMethod('compras'));

        $compraRef = new ReflectionClass(Compra::class);
        $this->assertTrue($compraRef->hasMethod('cuentaPorPagar'));
        $this->assertTrue($compraRef->hasMethod('detalles'));

        $cxpRef = new ReflectionClass(CuentaPorPagar::class);
        $this->assertTrue($cxpRef->hasMethod('proveedor'));
        $this->assertTrue($cxpRef->hasMethod('compra'));
        $this->assertTrue($cxpRef->hasMethod('abonos'));

        $abonoRef = new ReflectionClass(AbonoCuentaPorPagar::class);
        $this->assertTrue($abonoRef->hasMethod('cuentaPorPagar'));
        $this->assertTrue($abonoRef->hasMethod('metodoPago'));

        // Componentes Livewire
        $gestionProvRef = new ReflectionClass(GestionProveedores::class);
        $this->assertTrue($gestionProvRef->hasMethod('guardar'));
        $this->assertTrue($gestionProvRef->hasMethod('alternarEstado'));

        $gestionComprasRef = new ReflectionClass(GestionCompras::class);
        $this->assertTrue($gestionComprasRef->hasMethod('procesarCompra'));
        $this->assertTrue($gestionComprasRef->hasMethod('procesarAbono'));
        $this->assertTrue($gestionComprasRef->hasMethod('agregarItem'));
        $this->assertTrue($gestionComprasRef->hasMethod('eliminarItem'));
        $this->assertTrue($gestionComprasRef->hasMethod('getTotalesCompraProperty'));
    }

    /**
     * Test 3: Módulo de Cobranzas y Cuentas por Cobrar con Diferencial Cambiario.
     */
    public function test_modulo_cobranzas_y_cuentas_por_cobrar(): void
    {
        $servicioRef = new ReflectionClass(ServicioCobranzas::class);
        $this->assertTrue($servicioRef->hasMethod('obtenerEstadoCuentaCliente'));
        $this->assertTrue($servicioRef->hasMethod('obtenerReporteAntiguedadSaldos'));
        $this->assertTrue($servicioRef->hasMethod('registrarAbonoCliente'));

        $cxcRef = new ReflectionClass(CuentaPorCobrar::class);
        $this->assertTrue($cxcRef->hasMethod('abonos'));
        $this->assertTrue($cxcRef->hasMethod('cliente'));
        $this->assertTrue($cxcRef->hasMethod('factura'));

        $abonoCxcRef = new ReflectionClass(AbonoCuentaPorCobrar::class);
        $this->assertTrue($abonoCxcRef->hasMethod('cuentaPorCobrar'));
        $this->assertTrue($abonoCxcRef->hasMethod('metodoPago'));

        $gestionCobranzasRef = new ReflectionClass(GestionCobranzas::class);
        $this->assertTrue($gestionCobranzasRef->hasMethod('procesarCobro'));
        $this->assertTrue($gestionCobranzasRef->hasMethod('verEstadoCuenta'));
        $this->assertTrue($gestionCobranzasRef->hasMethod('getCalculoDiferencialProperty'));
    }

    /**
     * Test 4: Presupuestos y Cotizaciones Convertibles a Venta e Integración POS.
     */
    public function test_modulo_cotizaciones_e_integracion_pos(): void
    {
        $cotRef = new ReflectionClass(Cotizacion::class);
        $this->assertTrue($cotRef->hasMethod('detalles'));
        $this->assertTrue($cotRef->hasMethod('cliente'));
        $this->assertTrue($cotRef->hasMethod('usuario'));

        $detCotRef = new ReflectionClass(DetalleCotizacion::class);
        $this->assertTrue($detCotRef->hasMethod('cotizacion'));
        $this->assertTrue($detCotRef->hasMethod('producto'));

        $gestionCotRef = new ReflectionClass(GestionCotizaciones::class);
        $this->assertTrue($gestionCotRef->hasMethod('guardarCotizacion'));
        $this->assertTrue($gestionCotRef->hasMethod('abrirImpresion'));
        $this->assertTrue($gestionCotRef->hasMethod('cargarEnCaja'));
        $this->assertTrue($gestionCotRef->hasMethod('getTotalesCotizacionProperty'));

        // Integración con PuntoVenta
        $pvRef = new ReflectionClass(PuntoVenta::class);
        $this->assertTrue($pvRef->hasProperty('mostrarModalCotizaciones'));
        $this->assertTrue($pvRef->hasMethod('abrirModalCotizaciones'));
        $this->assertTrue($pvRef->hasMethod('cerrarModalCotizaciones'));
        $this->assertTrue($pvRef->hasMethod('cargarCotizacionEnCarrito'));
    }

    /**
     * Test 5: Liquidación Operativa de Nómina y Recibos.
     */
    public function test_modulo_nomina_liquidacion_operativa(): void
    {
        $servicioRef = new ReflectionClass(ServicioNomina::class);
        $this->assertTrue($servicioRef->hasMethod('asegurarConceptosBase'));
        $this->assertTrue($servicioRef->hasMethod('liquidarPeriodoNomina'));
        $this->assertTrue($servicioRef->hasMethod('generarReciboPago'));

        $gestionNominaRef = new ReflectionClass(GestionNomina::class);
        $this->assertTrue($gestionNominaRef->hasMethod('liquidarNomina'));
        $this->assertTrue($gestionNominaRef->hasMethod('verRecibo'));
        $this->assertTrue($gestionNominaRef->hasMethod('seleccionarTodos'));
        $this->assertTrue($gestionNominaRef->hasProperty('codigo_periodo'));
        $this->assertTrue($gestionNominaRef->hasProperty('cestaticket_mensual'));
        $this->assertTrue($gestionNominaRef->hasProperty('horasExtras'));
    }

    /**
     * Test 6: Contabilidad Manual, Estados Financieros y Exportación CSV.
     */
    public function test_modulo_contabilidad_manual_estados_financieros_y_csv(): void
    {
        $contRef = new ReflectionClass(GestionContabilidad::class);
        $this->assertTrue($contRef->hasMethod('guardarCuenta'));
        $this->assertTrue($contRef->hasMethod('guardarAsientoManual'));
        $this->assertTrue($contRef->hasMethod('getBalanceComprobacionProperty'));
        $this->assertTrue($contRef->hasMethod('getEstadoResultadosProperty'));
        $this->assertTrue($contRef->hasMethod('getBalanceGeneralProperty'));
        $this->assertTrue($contRef->hasMethod('getTotalesAsientoProperty'));
        $this->assertTrue($contRef->hasMethod('exportarCsv'));
    }

    /**
     * Test 7: Rutas del Bloque 3 registradas correctamente.
     */
    public function test_rutas_bloque_3_registradas(): void
    {
        $this->assertTrue(Route::has('admin.proveedores'));
        $this->assertTrue(Route::has('admin.compras'));
        $this->assertTrue(Route::has('admin.cobranzas'));
        $this->assertTrue(Route::has('admin.cotizaciones'));
    }
}
