<?php

namespace Tests\Unit;

use App\Livewire\Admin\GestionCobranzas;
use App\Livewire\Admin\GestionCompras;
use App\Livewire\Admin\GestionContabilidad;
use App\Livewire\Admin\GestionFacturas;
use App\Livewire\Admin\GestionInventario;
use App\Livewire\Admin\GestionMonedas;
use App\Livewire\Admin\GestionNomina;
use App\Livewire\Admin\LibrosFiscales;
use App\Livewire\PuntoVenta;
use App\Livewire\Restaurante\PosRestaurante;
use App\Models\BoletoAereo;
use App\Models\CuentaBancaria;
use App\Models\Factura;
use App\Models\Producto;
use App\Models\ProductoCombo;
use App\Models\ProductoComboItem;
use App\Models\ProductoLote;
use App\Models\ProductoSerial;
use App\Services\ContabilidadAutomaticaService;
use App\Services\KardexInventarioService;
use App\Services\ServicioCobranzas;
use App\Services\ServicioCompras;
use App\Services\ServicioFacturacion;
use App\Services\ServicioFiscalSeniat;
use App\Services\ServicioNomina;
use Carbon\Carbon;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class VerificacionOchoPilaresErpTest extends TestCase
{
    /**
     * Pilar 1: 💳 Punto de Venta (POS) - Caja rápida y Split Payment
     */
    public function test_pilar_1_pos_caja_rapida_y_split_payment(): void
    {
        // PuntoVenta
        $refPv = new ReflectionClass(PuntoVenta::class);
        $this->assertTrue($refPv->hasProperty('pagosRegistrados'));
        $this->assertTrue($refPv->hasProperty('montoPagoIngresado'));
        $this->assertTrue($refPv->hasProperty('metodoPagoId'));
        $this->assertTrue($refPv->hasProperty('metodoCambio'));

        $this->assertTrue($refPv->hasMethod('agregarPago'));
        $this->assertTrue($refPv->hasMethod('eliminarPago'));
        $this->assertTrue($refPv->hasMethod('seleccionarMetodo'));
        $this->assertTrue($refPv->hasMethod('setMontoRapido'));
        $this->assertTrue($refPv->hasMethod('procesarVenta'));

        // PosRestaurante
        $refPr = new ReflectionClass(PosRestaurante::class);
        $this->assertTrue($refPr->hasProperty('pagosRegistrados'));
        $this->assertTrue($refPr->hasProperty('montoPagoIngresado'));
        $this->assertTrue($refPr->hasMethod('agregarPago'));
        $this->assertTrue($refPr->hasMethod('eliminarPago'));
        $this->assertTrue($refPr->hasMethod('ejecutarCobroYFacturacion'));

        // ServicioFacturacion
        $refSf = new ReflectionClass(ServicioFacturacion::class);
        $this->assertTrue($refSf->hasMethod('procesarVenta'));
        $this->assertTrue($refSf->hasMethod('crearFactura'));

        // Verificación de lógica de pago rápido
        $pv = new PuntoVenta();
        $pv->setMontoRapido(20.00);
        $this->assertEquals(20.00, (float) $pv->montoPagoIngresado);
        $pv->setMontoRapido(50.00);
        $this->assertEquals(50.00, (float) $pv->montoPagoIngresado);
    }

    /**
     * Pilar 2: 🧾 Facturación Fiscal SENIAT - Imprenta digital y libros
     */
    public function test_pilar_2_facturacion_fiscal_seniat_imprenta_digital_y_libros(): void
    {
        // ServicioFiscalSeniat
        $refFs = new ReflectionClass(ServicioFiscalSeniat::class);
        $this->assertTrue($refFs->hasMethod('calcularIgtfQuirurgico'));
        $this->assertTrue($refFs->hasMethod('generarFirmaDigitalFiscal'));
        $this->assertTrue($refFs->hasMethod('generarTxtRetencionesIva'));
        $this->assertTrue($refFs->hasMethod('generarXmlRetencionesIslr'));
        $this->assertTrue($refFs->hasMethod('obtenerLibroVentas'));
        $this->assertTrue($refFs->hasMethod('obtenerLibroCompras'));

        // LibrosFiscales Livewire
        $refLf = new ReflectionClass(LibrosFiscales::class);
        $this->assertTrue($refLf->hasMethod('descargarTxtRetencionesIva'));
        $this->assertTrue($refLf->hasMethod('descargarXmlRetencionesIslr'));
        $this->assertTrue($refLf->hasMethod('exportarCsvLibroVentas'));
        $this->assertTrue($refLf->hasMethod('exportarCsvLibroCompras'));

        // Inmutabilidad y blindaje del modelo Factura
        $refFac = new ReflectionClass(Factura::class);
        $this->assertTrue($refFac->hasMethod('booted'));
        $this->assertTrue($refFac->hasMethod('esFacturaFiscal'));
        $this->assertTrue($refFac->hasMethod('esNotaCredito'));
    }

    /**
     * Pilar 3: 📦 Inventario Multialmacén - Lotes FEFO, seriales y combos
     */
    public function test_pilar_3_inventario_multialmacen_lotes_fefo_seriales_combos(): void
    {
        // KardexInventarioService
        $refKardex = new ReflectionClass(KardexInventarioService::class);
        $this->assertTrue($refKardex->hasMethod('descontarStockVenta'));
        $this->assertTrue($refKardex->hasMethod('reingresarStockDevolucion'));
        $this->assertTrue($refKardex->hasMethod('descontarComponentesCombo'));
        $this->assertTrue($refKardex->hasMethod('procesarSalidaLoteFEFO'));
        $this->assertTrue($refKardex->hasMethod('marcarSerialFacturado'));

        // ProductoLote y FEFO
        $refLote = new ReflectionClass(ProductoLote::class);
        $this->assertTrue($refLote->hasMethod('scopeFefo'));
        $this->assertTrue($refLote->hasMethod('diasParaVencer'));
        $this->assertTrue($refLote->hasMethod('nivelAlertaVencimiento'));

        $lote = new ProductoLote();
        $lote->fecha_vencimiento = Carbon::now()->addDays(5)->toDateString();
        $this->assertLessThanOrEqual(5, $lote->diasParaVencer());
        $this->assertEquals('CRITICO_30_DIAS', $lote->nivelAlertaVencimiento());

        // ProductoSerial
        $refSerial = new ReflectionClass(ProductoSerial::class);
        $this->assertTrue($refSerial->hasMethod('producto'));
        $this->assertTrue($refSerial->hasMethod('deposito'));
        $this->assertTrue($refSerial->hasMethod('factura'));

        // ProductoCombo y desgloses
        $refProd = new ReflectionClass(Producto::class);
        $this->assertTrue($refProd->hasMethod('componentesCombo'));
        $this->assertTrue($refProd->hasMethod('combosDondePertenece'));
        $this->assertTrue($refProd->hasMethod('esCombo'));
        $this->assertTrue($refProd->hasMethod('obtenerStockDisponibleEnDeposito'));

        $this->assertTrue(class_exists(ProductoCombo::class));
        $this->assertTrue(class_exists(ProductoComboItem::class));
    }

    /**
     * Pilar 4: 📊 Contabilidad VEN-NIF - Asientos automáticos y balance
     */
    public function test_pilar_4_contabilidad_ven_nif_asientos_automaticos_y_balance(): void
    {
        // ContabilidadAutomaticaService
        $servicioContable = new ContabilidadAutomaticaService();
        $refCas = new ReflectionClass(ContabilidadAutomaticaService::class);
        $this->assertTrue($refCas->hasMethod('validarPartidaDoble'));
        $this->assertTrue($refCas->hasMethod('registrarAsientoVenta'));
        $this->assertTrue($refCas->hasMethod('registrarAsientoNotaCredito'));

        // Partida doble estricta: Debe === Haber
        $servicioContable->validarPartidaDoble(1250.50, 1250.50);

        // Descuadre debe arrojar excepción
        $this->expectException(\Exception::class);
        $servicioContable->validarPartidaDoble(1250.50, 1250.00);
    }

    /**
     * Pilar 4 (Segunda Parte): Balances y Estados Financieros VEN-NIF
     */
    public function test_pilar_4_balances_y_estados_financieros(): void
    {
        $refGc = new ReflectionClass(GestionContabilidad::class);
        $this->assertTrue($refGc->hasMethod('getBalanceComprobacionProperty'));
        $this->assertTrue($refGc->hasMethod('getEstadoResultadosProperty'));
        $this->assertTrue($refGc->hasMethod('getBalanceGeneralProperty'));
        $this->assertTrue($refGc->hasMethod('guardarAsientoManual'));
        $this->assertTrue($refGc->hasMethod('exportarCsv'));
    }

    /**
     * Pilar 5: 👥 Nómina y RRHH - Retenciones ley venezolana
     */
    public function test_pilar_5_nomina_rrhh_retenciones_ley_venezolana(): void
    {
        $servicioNomina = new ServicioNomina();
        $refSn = new ReflectionClass(ServicioNomina::class);

        $this->assertTrue($refSn->hasMethod('asegurarConceptosBase'));
        $this->assertTrue($refSn->hasMethod('liquidarPeriodoNomina'));
        $this->assertTrue($refSn->hasMethod('generarReciboPago'));

        // Gestión de Nómina Livewire
        $refGn = new ReflectionClass(GestionNomina::class);
        $this->assertTrue($refGn->hasMethod('liquidarNomina'));
        $this->assertTrue($refGn->hasMethod('verRecibo'));
        $this->assertTrue($refGn->hasProperty('cestaticket_mensual'));
        $this->assertTrue($refGn->hasProperty('codigo_periodo'));

        // Verificar presencia de los conceptos y porcentajes de ley venezolana: SSO (4%), SPF (0.5%), FAOV (1%), Cestaticket
        $sourceNomina = file_get_contents(app_path('Services/ServicioNomina.php'));
        $this->assertStringContainsString('DED_SSO', $sourceNomina);
        $this->assertStringContainsString('Seguro Social Obligatorio (SSO 4%)', $sourceNomina);
        $this->assertStringContainsString('DED_SPF', $sourceNomina);
        $this->assertStringContainsString('Paro Forzoso (SPF 0.5%)', $sourceNomina);
        $this->assertStringContainsString('DED_FAOV', $sourceNomina);
        $this->assertStringContainsString('FAOV 1%', $sourceNomina);
        $this->assertStringContainsString('ASIG_CESTATICKET', $sourceNomina);
        $this->assertStringContainsString('Bono de Alimentación (Cestaticket)', $sourceNomina);
    }

    /**
     * Pilar 6: 🏦 Bancos y Tesorería - Cuentas y conciliación
     */
    public function test_pilar_6_bancos_y_tesoreria_cuentas_y_conciliacion(): void
    {
        // Modelo CuentaBancaria
        $this->assertTrue(class_exists(CuentaBancaria::class));
        $refCb = new ReflectionClass(CuentaBancaria::class);
        $this->assertTrue($refCb->hasMethod('moneda'));

        $cb = new CuentaBancaria();
        $cb->banco_nombre = 'Banco de Venezuela';
        $cb->numero_cuenta = '0102-0100-00-0000000001';
        $cb->tipo_cuenta = 'CORRIENTE';
        $cb->saldo_actual = 54000.50;
        $cb->activa = true;

        $this->assertEquals('Banco de Venezuela', $cb->banco_nombre);
        $this->assertEquals('0102-0100-00-0000000001', $cb->numero_cuenta);
        $this->assertEquals(54000.50, (float) $cb->saldo_actual);
        $this->assertTrue((bool) $cb->activa);

        // Gestión en GestionMonedas Livewire
        $refGm = new ReflectionClass(GestionMonedas::class);
        $this->assertTrue($refGm->hasProperty('mostrarModalCuentaBancaria'));
        $this->assertTrue($refGm->hasProperty('cbBancoNombre'));
        $this->assertTrue($refGm->hasProperty('cbNumeroCuenta'));
        $this->assertTrue($refGm->hasProperty('cbTipoCuenta'));
        $this->assertTrue($refGm->hasProperty('cbSaldoActual'));

        $this->assertTrue($refGm->hasMethod('abrirModalCrearCuentaBancaria'));
        $this->assertTrue($refGm->hasMethod('abrirModalEditarCuentaBancaria'));
        $this->assertTrue($refGm->hasMethod('guardarCuentaBancaria'));
        $this->assertTrue($refGm->hasMethod('alternarCuentaBancaria'));
        $this->assertTrue($refGm->hasMethod('eliminarCuentaBancaria'));

        // Conciliación de Pagos en GestionFacturas
        $refGf = new ReflectionClass(GestionFacturas::class);
        $this->assertTrue($refGf->hasProperty('facturaSeleccionadaId'));
        $gfSource = file_get_contents(app_path('Livewire/Admin/GestionFacturas.php'));
        $this->assertStringContainsString('conciliacionPagos', $gfSource);
    }

    /**
     * Pilar 7: 📈 Cuentas por Cobrar/Pagar - Créditos, límites y mora
     */
    public function test_pilar_7_cuentas_por_cobrar_pagar_creditos_limites_y_mora(): void
    {
        // ServicioCobranzas (CxC)
        $refSc = new ReflectionClass(ServicioCobranzas::class);
        $this->assertTrue($refSc->hasMethod('obtenerEstadoCuentaCliente'));
        $this->assertTrue($refSc->hasMethod('obtenerReporteAntiguedadSaldos'));
        $this->assertTrue($refSc->hasMethod('registrarAbonoCliente'));

        // GestionCobranzas Livewire
        $refGc = new ReflectionClass(GestionCobranzas::class);
        $this->assertTrue($refGc->hasMethod('procesarCobro'));
        $this->assertTrue($refGc->hasMethod('verEstadoCuenta'));
        $this->assertTrue($refGc->hasMethod('getCalculoDiferencialProperty'));

        // ServicioCompras (CxP)
        $refScp = new ReflectionClass(ServicioCompras::class);
        $this->assertTrue($refScp->hasMethod('procesarFacturaCompra'));
        $this->assertTrue($refScp->hasMethod('registrarAbonoProveedor'));

        // GestionCompras Livewire
        $refGcp = new ReflectionClass(GestionCompras::class);
        $this->assertTrue($refGcp->hasMethod('procesarCompra'));
        $this->assertTrue($refGcp->hasMethod('procesarAbono'));
        $this->assertTrue($refGcp->hasMethod('getTotalesCompraProperty'));
    }

    /**
     * Pilar 8: ✈️ Boletos Aéreos / Transporte - Documento especial SENIAT
     */
    public function test_pilar_8_boletos_aereos_transporte_documento_especial_seniat(): void
    {
        // Modelo BoletoAereo
        $this->assertTrue(class_exists(BoletoAereo::class));
        $refBa = new ReflectionClass(BoletoAereo::class);
        $this->assertTrue($refBa->hasMethod('generarNumeroBoleto'));
        $this->assertTrue($refBa->hasMethod('asegurarTablaExiste'));
        $this->assertTrue($refBa->hasMethod('usuario'));

        // Generar número de boleto: exactamente 14 caracteres reglamentarios SENIAT
        $numeroBoleto = BoletoAereo::generarNumeroBoleto('044');
        $this->assertEquals(14, strlen($numeroBoleto), "El número de boleto debe tener exactamente 14 caracteres según providencia SENIAT");
        $this->assertStringStartsWith('044', $numeroBoleto);

        // Operaciones de Boletos en GestionFacturas Livewire
        $refGf = new ReflectionClass(GestionFacturas::class);
        $this->assertTrue($refGf->hasProperty('bolPrefijoAerolinea'));
        $this->assertTrue($refGf->hasProperty('bolPasajeroNombre'));
        $this->assertTrue($refGf->hasProperty('bolPasajeroDoc'));
        $this->assertTrue($refGf->hasProperty('bolTarifaBase'));
        $this->assertTrue($refGf->hasProperty('bolTasas'));
        $this->assertTrue($refGf->hasProperty('mostrarModalCrearBoleto'));
        $this->assertTrue($refGf->hasProperty('mostrarModalVerBoleto'));

        $this->assertTrue($refGf->hasMethod('abrirModalCrearBoleto'));
        $this->assertTrue($refGf->hasMethod('guardarBoleto'));
        $this->assertTrue($refGf->hasMethod('verBoleto'));
        $this->assertTrue($refGf->hasMethod('cerrarModalBoleto'));
    }
}
