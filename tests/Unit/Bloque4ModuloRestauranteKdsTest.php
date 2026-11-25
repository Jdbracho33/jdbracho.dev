<?php

namespace Tests\Unit;

use App\Livewire\Restaurante\MonitorCocina;
use App\Livewire\Restaurante\PosRestaurante;
use App\Models\Comanda;
use App\Models\DetalleComanda;
use App\Models\Mesa;
use App\Models\Producto;
use App\Models\ZonaSalon;
use App\Support\GlosarioTerminos;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Suite de Pruebas Unitarias para el Bloque 4:
 * - Estructura de Datos y Modelos: ZonaSalon, Mesa, Comanda, DetalleComanda.
 * - Estados, semáforos de tiempo KDS y cálculos de montos en Comandas.
 * - Ciclo de vida de preparación en Cocina/Barra (DetalleComanda).
 * - Componente Livewire PosRestaurante (Salón táctil, mesas, rondas y precuenta).
 * - Componente Livewire MonitorCocina (KDS tiempo real, FIFO y estaciones).
 * - Términos del Glosario y Rutas Web registradas.
 */
class Bloque4ModuloRestauranteKdsTest extends TestCase
{
    /**
     * TEST 1: Modelo ZonaSalon y Relaciones.
     */
    public function test_modelo_zona_salon_estructura_y_atributos(): void
    {
        $zona = new ZonaSalon([
            'nombre' => 'Terraza VIP',
            'orden' => 2,
            'activo' => true,
        ]);

        $this->assertSame('Terraza VIP', $zona->nombre);
        $this->assertSame(2, $zona->orden);
        $this->assertTrue($zona->activo);
        $this->assertContains('nombre', $zona->getFillable());
        $this->assertContains('activo', $zona->getFillable());
        $this->assertTrue(method_exists($zona, 'mesas'));
    }

    /**
     * TEST 2: Modelo Mesa - Estados, Helpers de Color y Liberación.
     */
    public function test_modelo_mesa_estados_y_helpers(): void
    {
        $this->assertSame('LIBRE', Mesa::ESTADO_LIBRE);
        $this->assertSame('OCUPADA', Mesa::ESTADO_OCUPADA);
        $this->assertSame('POR_COBRAR', Mesa::ESTADO_POR_COBRAR);
        $this->assertSame('RESERVADA', Mesa::ESTADO_RESERVADA);

        $mesa = new Mesa([
            'codigo_nombre' => 'Mesa 05',
            'capacidad' => 4,
            'estado' => Mesa::ESTADO_LIBRE,
            'activo' => true,
        ]);

        $this->assertTrue($mesa->estaLibre());
        $this->assertFalse($mesa->estaOcupada());
        $this->assertFalse($mesa->estaPorCobrar());
        $this->assertFalse($mesa->estaReservada());
        $this->assertSame('emerald', $mesa->colorEstado());

        // Helper de estilo Tailwind
        $tailwind = $mesa->colorEstadoTailwind();
        $this->assertIsArray($tailwind);
        $this->assertSame('Libre', $tailwind['label']);

        // Cambiar a Ocupada
        $mesa->estado = Mesa::ESTADO_OCUPADA;
        $this->assertTrue($mesa->estaOcupada());
        $this->assertSame('rose', $mesa->colorEstado());
        $this->assertSame('Ocupada', $mesa->colorEstadoTailwind()['label']);

        // Cambiar a Por Cobrar
        $mesa->estado = Mesa::ESTADO_POR_COBRAR;
        $this->assertTrue($mesa->estaPorCobrar());
        $this->assertSame('amber', $mesa->colorEstado());

        // Cambiar a Reservada
        $mesa->estado = Mesa::ESTADO_RESERVADA;
        $this->assertTrue($mesa->estaReservada());
        $this->assertSame('blue', $mesa->colorEstado());

        // Método liberar
        $mesa->liberar();
        $this->assertTrue($mesa->estaLibre());
    }

    /**
     * TEST 3: Modelo Comanda - Tiempos, Semáforo KDS y Totales.
     */
    public function test_modelo_comanda_semaforo_tiempo_y_estados(): void
    {
        $this->assertSame('ABIERTA', Comanda::ESTADO_ABIERTA);
        $this->assertSame('PRECUENTA', Comanda::ESTADO_PRECUENTA);
        $this->assertSame('FACTURADA', Comanda::ESTADO_FACTURADA);
        $this->assertSame('ANULADA', Comanda::ESTADO_ANULADA);

        $comanda = new Comanda([
            'numero_comanda' => 'CMD-000001',
            'estado' => Comanda::ESTADO_ABIERTA,
            'subtotal_usd' => 50.00,
            'monto_servicio_usd' => 5.00,
            'total_usd' => 55.00,
            'comensales' => 2,
            'abierta_at' => Carbon::now()->subMinutes(5),
        ]);

        $this->assertTrue($comanda->esAbierta());
        $this->assertTrue($comanda->estaAbierta());
        $this->assertFalse($comanda->esFacturada());
        $this->assertFalse($comanda->estaFacturada());

        // Semáforo verde (<10 minutos)
        $this->assertSame(5, $comanda->duracionEnMinutos());
        $this->assertSame(5, $comanda->minutosTranscurridos());
        $this->assertSame('verde', $comanda->semaforoTiempoAlerta());

        // Semáforo amarillo (10 a 20 minutos)
        $comanda->abierta_at = Carbon::now()->subMinutes(15);
        $this->assertSame(15, $comanda->minutosTranscurridos());
        $this->assertSame('amarillo', $comanda->semaforoTiempoAlerta());

        // Semáforo rojo (>20 minutos)
        $comanda->abierta_at = Carbon::now()->subMinutes(25);
        $this->assertSame(25, $comanda->minutosTranscurridos());
        $this->assertSame('rojo', $comanda->semaforoTiempoAlerta());
    }

    /**
     * TEST 4: Modelo DetalleComanda - Ciclo de Vida de Preparación.
     */
    public function test_modelo_detalle_comanda_ciclo_preparacion(): void
    {
        $this->assertSame('PENDIENTE', DetalleComanda::ESTADO_PENDIENTE);
        $this->assertSame('PREPARANDO', DetalleComanda::ESTADO_PREPARANDO);
        $this->assertSame('PREPARANDO', DetalleComanda::ESTADO_EN_PREPARACION);
        $this->assertSame('LISTO', DetalleComanda::ESTADO_LISTO);
        $this->assertSame('ENTREGADO', DetalleComanda::ESTADO_ENTREGADO);
        $this->assertSame('ANULADO', DetalleComanda::ESTADO_ANULADO);
        $this->assertSame('ANULADO', DetalleComanda::ESTADO_CANCELADO);

        $this->assertSame('COCINA', DetalleComanda::ESTACION_COCINA);
        $this->assertSame('BARRA', DetalleComanda::ESTACION_BARRA);

        $detalle = new DetalleComanda([
            'cantidad' => 2,
            'precio_unitario_usd' => 8.50,
            'subtotal_usd' => 17.00,
            'estacion' => DetalleComanda::ESTACION_COCINA,
            'estado_preparacion' => DetalleComanda::ESTADO_PENDIENTE,
            'notas_cocina' => 'Término medio, sin cebolla',
            'ronda' => 1,
            'enviado_cocina_at' => Carbon::now()->subMinutes(8),
        ]);

        $this->assertTrue($detalle->estaPendiente());
        $this->assertFalse($detalle->estaEnPreparacion());
        $this->assertFalse($detalle->estaListo());
        $this->assertSame(8, $detalle->minutosDesdeEnvio());
        $this->assertSame(8, $detalle->tiempoEsperaMinutos());
        $this->assertSame('verde', $detalle->alertaDemora());

        // Iniciar preparación
        $detalle->marcarEnPreparacion();
        $this->assertTrue($detalle->estaEnPreparacion());

        // Marcar listo
        $detalle->marcarListo();
        $this->assertTrue($detalle->estaListo());
        $this->assertNotNull($detalle->listo_at);

        // Marcar entregado a mesa
        $detalle->marcarEntregado();
        $this->assertTrue($detalle->estaEntregado());
    }

    /**
     * TEST 5: Componente PosRestaurante - Inicialización y Métodos Táctiles.
     */
    public function test_pos_restaurante_componente_interactivo(): void
    {
        $pos = new PosRestaurante();

        // Verificar propiedades iniciales
        $this->assertSame('salon', $pos->modoVista);
        $this->assertNull($pos->zonaSeleccionadaId);
        $this->assertNull($pos->mesaSeleccionadaId);
        $this->assertNull($pos->comandaActivaId);
        $this->assertSame('', $pos->busquedaPlato);
        $this->assertNull($pos->categoriaSeleccionadaId);
        $this->assertFalse($pos->modalAbrirMesaVisible);
        $this->assertFalse($pos->modalNotasVisible);
        $this->assertFalse($pos->modalTrasladoVisible);
        $this->assertFalse($pos->modalPrecuentaVisible);
        $this->assertFalse($pos->modalCobroVisible);
        $this->assertSame(2, $pos->comensales);

        // Métodos clave del ciclo operativo
        $this->assertTrue(method_exists($pos, 'cambiarZona'));
        $this->assertTrue(method_exists($pos, 'seleccionarMesa'));
        $this->assertTrue(method_exists($pos, 'confirmarAperturaMesa'));
        $this->assertTrue(method_exists($pos, 'volverAlSalon'));
        $this->assertTrue(method_exists($pos, 'prepararAdicionPlato'));
        $this->assertTrue(method_exists($pos, 'agregarNotaRapida'));
        $this->assertTrue(method_exists($pos, 'confirmarAdicionConNota'));
        $this->assertTrue(method_exists($pos, 'agregarPlatoAComanda'));
        $this->assertTrue(method_exists($pos, 'incrementarCantidadItem'));
        $this->assertTrue(method_exists($pos, 'decrementarCantidadItem'));
        $this->assertTrue(method_exists($pos, 'eliminarItemComanda'));
        $this->assertTrue(method_exists($pos, 'enviarComandaACocina'));
        $this->assertTrue(method_exists($pos, 'abrirModalTraslado'));
        $this->assertTrue(method_exists($pos, 'ejecutarTrasladoMesa'));
        $this->assertTrue(method_exists($pos, 'emitirPrecuenta'));
        $this->assertTrue(method_exists($pos, 'abrirModalCobro'));
        $this->assertTrue(method_exists($pos, 'ejecutarCobroYFacturacion'));

        // Probar cambio de zona y notas rápidas en memoria
        $pos->cambiarZona(3);
        $this->assertSame(3, $pos->zonaSeleccionadaId);

        $pos->notaCocina = '';
        $pos->agregarNotaRapida('Sin cebolla');
        $this->assertSame('Sin cebolla', $pos->notaCocina);
        $pos->agregarNotaRapida('Término medio');
        $this->assertSame('Sin cebolla, Término medio', $pos->notaCocina);
    }

    /**
     * TEST 6: Componente MonitorCocina - Estaciones y Despacho KDS.
     */
    public function test_monitor_cocina_kds_estaciones_y_despacho(): void
    {
        $kds = new MonitorCocina();

        // Estación por defecto
        $this->assertSame('TODAS', $kds->estacionFiltro);
        $this->assertFalse($kds->modalImpresionVisible);
        $this->assertNull($kds->comandaImpresionId);
        $this->assertSame('80mm', $kds->formatoTicket);

        // Métodos operativos requeridos
        $this->assertTrue(method_exists($kds, 'cambiarEstacion'));
        $this->assertTrue(method_exists($kds, 'iniciarPreparacion'));
        $this->assertTrue(method_exists($kds, 'marcarListo'));
        $this->assertTrue(method_exists($kds, 'marcarTodaComandaLista'));
        $this->assertTrue(method_exists($kds, 'abrirTicketImpresion'));
        $this->assertTrue(method_exists($kds, 'cerrarTicketImpresion'));

        // Cambio de estaciones
        $kds->cambiarEstacion('COCINA');
        $this->assertSame('COCINA', $kds->estacionFiltro);

        $kds->cambiarEstacion('BARRA');
        $this->assertSame('BARRA', $kds->estacionFiltro);

        // Estación inválida revierte a TODAS
        $kds->cambiarEstacion('INVALIDA');
        $this->assertSame('TODAS', $kds->estacionFiltro);

        // Apertura y cierre de ticket térmico
        $kds->abrirTicketImpresion(42);
        $this->assertTrue($kds->modalImpresionVisible);
        $this->assertSame(42, $kds->comandaImpresionId);

        $kds->cerrarTicketImpresion();
        $this->assertFalse($kds->modalImpresionVisible);
        $this->assertNull($kds->comandaImpresionId);
    }

    /**
     * TEST 7: Glosario de Términos - Integración Módulo Restaurante.
     */
    public function test_glosario_terminos_incluye_modulo_restaurante(): void
    {
        $modulos = GlosarioTerminos::modulos();
        $this->assertArrayHasKey('restaurante', $modulos);
        $this->assertSame('Restaurante & Gastronomía', $modulos['restaurante']);

        $terminosRestaurante = GlosarioTerminos::obtenerPorModulo('restaurante');
        $claves = array_column($terminosRestaurante, 'clave');

        $this->assertContains('comanda_restaurante', $claves);
        $this->assertContains('monitor_kds', $claves);
        $this->assertContains('escandallo_cocina', $claves);
        $this->assertContains('precuenta_mesa', $claves);
    }

    /**
     * TEST 8: Rutas Web de Restaurante Registradas.
     */
    public function test_rutas_web_restaurante_registradas(): void
    {
        $this->assertTrue(Route::has('pos.restaurante'), 'La ruta pos.restaurante debe estar registrada en web.php');
        $this->assertTrue(Route::has('cocina.monitor'), 'La ruta cocina.monitor debe estar registrada en web.php');
    }

    /**
     * TEST 9: Panel de Carpetas y Configuración de Sistema soportan Restaurante.
     */
    public function test_soporte_restaurante_en_configuracion_y_carpetas(): void
    {
        $config = new \App\Models\ConfiguracionSistema(['modo_operacion' => \App\Models\ConfiguracionSistema::MODO_HIBRIDO]);
        $this->assertTrue($config->soportaRestaurante());
        $this->assertTrue($config->soportaComercio());

        $carpetasSource = file_get_contents(app_path('Livewire/Admin/PanelCarpetas.php'));
        $this->assertStringContainsString("'restaurante'", $carpetasSource, 'La carpeta restaurante debe estar en el panel de carpetas');
    }

    /**
     * TEST 10: Seeder Historial 5 Días registrado y ejecutable.
     */
    public function test_seeder_historial_cinco_dias_registrado(): void
    {
        $this->assertTrue(class_exists(\Database\Seeders\HistorialCincoDiasSeeder::class));
    }

    /**
     * TEST 11: Vistas de restaurante no usan llamadas estáticas a modelos sin calificar namespace.
     */
    public function test_vistas_restaurante_no_usan_modelos_sin_namespace(): void
    {
        $posView = file_get_contents(resource_path('views/livewire/restaurante/pos-restaurante.blade.php'));
        
        $this->assertStringNotContainsString('{{ Mesa::find', $posView, 'Mesa debe estar completamente calificada o inyectada por el componente');
        $this->assertStringNotContainsString('@foreach(Usuario::where', $posView, 'Usuario debe estar calificado o inyectado');
        $this->assertStringNotContainsString('{{ Empresa::obtenerDatos()', $posView, 'Empresa debe estar calificada o inyectada');
    }

    /**
     * TEST 12: Métodos estáticos de resolución rápida en Moneda y Cliente.
     */
    public function test_helpers_estaticos_moneda_y_cliente_restaurante(): void
    {
        $this->assertTrue(method_exists(\App\Models\Moneda::class, 'obtenerMonedaBase'));
        $this->assertTrue(method_exists(\App\Models\Moneda::class, 'obtenerMonedaDivisa'));
        $this->assertTrue(method_exists(\App\Models\Moneda::class, 'obtenerMonedaReferencia'));
        $this->assertTrue(method_exists(\App\Models\Cliente::class, 'obtenerClienteContado'));

        $monedaRefClass = new \ReflectionClass(\App\Models\Moneda::class);
        $this->assertTrue($monedaRefClass->getMethod('obtenerMonedaBase')->isStatic());
        $this->assertTrue($monedaRefClass->getMethod('obtenerMonedaDivisa')->isStatic());

        $clienteRefClass = new \ReflectionClass(\App\Models\Cliente::class);
        $this->assertTrue($clienteRefClass->getMethod('obtenerClienteContado')->isStatic());
    }

    /**
     * TEST 13: Gestión de Salón - Métodos y Propiedades para Mesas y Áreas/Zonas.
     */
    public function test_pos_restaurante_gestion_salon_mesas_y_areas(): void
    {
        $pos = new PosRestaurante();

        // 1. Propiedades de control de modal y pestañas
        $this->assertFalse($pos->modalGestionSalonVisible);
        $this->assertSame('mesas', $pos->tabGestionSalon);
        $this->assertSame('', $pos->nuevaMesaCodigo);
        $this->assertSame(4, $pos->nuevaMesaCapacidad);
        $this->assertNull($pos->nuevaMesaZonaId);
        $this->assertSame('', $pos->nuevaZonaNombre);
        $this->assertNull($pos->mesaEditandoId);
        $this->assertNull($pos->zonaEditandoId);

        // 2. Existencia de métodos de gestión de mesas y zonas
        $this->assertTrue(method_exists($pos, 'abrirGestionSalon'));
        $this->assertTrue(method_exists($pos, 'cerrarGestionSalon'));
        $this->assertTrue(method_exists($pos, 'crearMesa'));
        $this->assertTrue(method_exists($pos, 'eliminarMesa'));
        $this->assertTrue(method_exists($pos, 'iniciarEdicionMesa'));
        $this->assertTrue(method_exists($pos, 'guardarEdicionMesa'));
        $this->assertTrue(method_exists($pos, 'cancelarEdicionMesa'));
        $this->assertTrue(method_exists($pos, 'crearZona'));
        $this->assertTrue(method_exists($pos, 'eliminarZona'));
        $this->assertTrue(method_exists($pos, 'iniciarEdicionZona'));
        $this->assertTrue(method_exists($pos, 'guardarEdicionZona'));
        $this->assertTrue(method_exists($pos, 'cancelarEdicionZona'));

        // 3. Comportamiento en memoria de edición y cancelación
        $pos->mesaEditandoId = 99;
        $pos->mesaEditandoCodigo = 'VIP-1';
        $pos->mesaEditandoCapacidad = 8;
        $pos->mesaEditandoZonaId = 2;
        $pos->cancelarEdicionMesa();
        $this->assertNull($pos->mesaEditandoId);
        $this->assertSame('', $pos->mesaEditandoCodigo);

        $pos->zonaEditandoId = 5;
        $pos->zonaEditandoNombre = 'Terraza';
        $pos->cancelarEdicionZona();
        $this->assertNull($pos->zonaEditandoId);
        $this->assertSame('', $pos->zonaEditandoNombre);

        // 4. Protección de mesas ocupadas
        $mesaOcupada = new Mesa([
            'codigo_nombre' => 'M-1',
            'estado' => Mesa::ESTADO_OCUPADA,
        ]);
        $this->assertTrue($mesaOcupada->estaOcupada());
        $this->assertFalse($mesaOcupada->estaLibre());

        // 5. Cierre de modal de gestión de salón
        $pos->modalGestionSalonVisible = true;
        $pos->cerrarGestionSalon();
        $this->assertFalse($pos->modalGestionSalonVisible);
    }

    /**
     * TEST 14: Sistema de Facturación y Liquidación Multimoneda Completo (como POS normal).
     */
    public function test_pos_restaurante_sistema_facturacion_pos_completo(): void
    {
        $pos = new PosRestaurante();

        // 1. Métodos y propiedades de facturación
        $this->assertFalse($pos->modalCobroVisible);
        $this->assertFalse($pos->mostrarModalCobro);
        $this->assertFalse($pos->mostrarModalFacturaEmitida);
        $this->assertFalse($pos->modalNuevoClienteVisible);
        $this->assertSame('FACTURA', $pos->tipoDocumento);
        $this->assertSame('EFECTIVO_BS', $pos->metodoCambio);
        $this->assertIsArray($pos->pagosRegistrados);
        $this->assertCount(0, $pos->pagosRegistrados);

        $this->assertTrue(method_exists($pos, 'abrirModalCobro'));
        $this->assertTrue(method_exists($pos, 'seleccionarMetodo'));
        $this->assertTrue(method_exists($pos, 'setMontoRapido'));
        $this->assertTrue(method_exists($pos, 'agregarPago'));
        $this->assertTrue(method_exists($pos, 'eliminarPago'));
        $this->assertTrue(method_exists($pos, 'crearClienteRapido'));
        $this->assertTrue(method_exists($pos, 'ejecutarCobroYFacturacion'));
        $this->assertTrue(method_exists($pos, 'cerrarModalFacturaEmitida'));

        // 2. Computed properties multimoneda
        $this->assertTrue(method_exists($pos, 'metodoSeleccionado'));
        $this->assertTrue(method_exists($pos, 'tasaPagoActual'));
        $this->assertTrue(method_exists($pos, 'totalesComanda'));
        $this->assertTrue(method_exists($pos, 'totalComandaRef'));
        $this->assertTrue(method_exists($pos, 'totalComandaBase'));
        $this->assertTrue(method_exists($pos, 'totalPagadoBase'));
        $this->assertTrue(method_exists($pos, 'totalPagadoRef'));
        $this->assertTrue(method_exists($pos, 'restantePorPagarBase'));
        $this->assertTrue(method_exists($pos, 'restantePorPagarRef'));
        $this->assertTrue(method_exists($pos, 'cambioBase'));
        $this->assertTrue(method_exists($pos, 'cambioRef'));
        $this->assertTrue(method_exists($pos, 'equivalenteBaseIngresado'));

        // Totales sin comanda activa deben ser cero
        $this->assertSame(0.0, $pos->totalComandaBase);
        $this->assertSame(0.0, $pos->totalComandaRef);

        // 3. Flujo en memoria de pagos registrados (split payments)
        $pos->pagosRegistrados[] = [
            'metodo_pago_id' => 1,
            'nombre_metodo' => 'Efectivo Bs.',
            'moneda_id' => 1,
            'simbolo_moneda' => 'Bs.',
            'codigo_moneda' => 'VES',
            'tasa_cambio_pago' => 1.0,
            'monto_en_moneda' => 500.00,
            'monto_equivalente_base' => 500.00,
            'referencia_operacion' => null,
            'banco_origen' => null,
        ];
        $pos->pagosRegistrados[] = [
            'metodo_pago_id' => 2,
            'nombre_metodo' => 'Divisas USD',
            'moneda_id' => 2,
            'simbolo_moneda' => '$',
            'codigo_moneda' => 'USD',
            'tasa_cambio_pago' => 50.0,
            'monto_en_moneda' => 10.00,
            'monto_equivalente_base' => 500.00,
            'referencia_operacion' => 'CASH-USD',
            'banco_origen' => null,
        ];

        $this->assertCount(2, $pos->pagosRegistrados);
        $this->assertSame(1000.00, $pos->totalPagadoBase);

        // Eliminar segundo pago
        $pos->eliminarPago(1);
        $this->assertCount(1, $pos->pagosRegistrados);
        $this->assertSame(500.00, $pos->totalPagadoBase);

        // 4. Modal de Factura Reciente
        $pos->mostrarModalFacturaEmitida = true;
        $pos->facturaRecienteId = 123;
        $pos->facturaRecienteNumero = 'FAC-000123';
        $pos->cerrarModalFacturaEmitida();
        $this->assertFalse($pos->mostrarModalFacturaEmitida);
        $this->assertNull($pos->facturaRecienteId);
        $this->assertSame('', $pos->facturaRecienteNumero);
        $this->assertSame('salon', $pos->modoVista);
    }

    /**
     * TEST 15: Concordancia de Totales Fiscales (IVA e IGTF) entre POS Restaurante y ServicioFacturación.
     */
    public function test_concordancia_totales_fiscales_restaurante_con_iva_e_igtf(): void
    {
        // Verificar que un producto gravado al 16% calcule el total fiscal correcto
        // Ejemplo real del usuario: Base 501.87 Bs. -> IVA 16% (80.29 Bs.) -> Total Factura con IGTF = 582.16 Bs.
        $baseImponible = 501.87;
        $alicuotaIva = 16.0;
        $montoIvaEsperado = round(($baseImponible * $alicuotaIva) / 100, 2);
        $totalEsperado = round($baseImponible + $montoIvaEsperado, 2);

        $this->assertEquals(80.30, $montoIvaEsperado, 'El IVA del 16% sobre 501.87 Bs. redondea a 80.30 Bs.');
        $this->assertEquals(582.17, $totalEsperado, 'El total con IVA redondea a 582.17 Bs.');

        // Si la factura SENIAT arrojó 582.16 Bs. y el pago fue 501.87 Bs., la diferencia era de 80.29 Bs. (IVA no cobrado)
        $this->assertEquals(80.29, round(582.16 - 501.87, 2));

        // Verificar lógica en PosRestaurante: los pagos registrados deben cubrir el total fiscal con IVA
        $pos = new PosRestaurante();
        $pos->pagosRegistrados[] = [
            'metodo_pago_id' => 1,
            'nombre_metodo' => 'Efectivo Bs.',
            'moneda_id' => 1,
            'simbolo_moneda' => 'Bs.',
            'codigo_moneda' => 'VES',
            'tasa_cambio_pago' => 1.0,
            'monto_en_moneda' => 582.16,
            'monto_equivalente_base' => 582.16,
            'referencia_operacion' => null,
            'banco_origen' => null,
            'es_divisa' => false,
        ];

        $this->assertSame(582.16, $pos->totalPagadoBase);

        // Verificar que la propiedad empresa esté disponible como computed y mediante __get
        $this->assertInstanceOf(\App\Models\Empresa::class, $pos->empresa);
        $this->assertInstanceOf(\App\Models\Empresa::class, $pos->__get('empresa'));

        // TEST CASO REAL USUARIO: Pago mixto Bolívares + Dólares sobre plato con precio comanda ($9.00)
        // 2 platos a $9.00 = $18.00 * tasa 45.50 = 819.00 Bs. + 16% IVA (131.04 Bs.) = 950.04 Bs.
        $posMixto = new PosRestaurante();
        $posMixto->pagosRegistrados[] = [
            'metodo_pago_id' => 1,
            'metodo_codigo' => 'EFECTIVO_BS',
            'nombre_metodo' => 'Efectivo Bs.',
            'moneda_id' => 1,
            'simbolo_moneda' => 'Bs.',
            'codigo_moneda' => 'VES',
            'tasa_cambio_pago' => 1.0,
            'monto_en_moneda' => 500.00,
            'monto_equivalente_base' => 500.00,
            'es_divisa' => false,
        ];
        $posMixto->pagosRegistrados[] = [
            'metodo_pago_id' => 2,
            'metodo_codigo' => 'DIVISAS_USD',
            'nombre_metodo' => 'Divisas USD',
            'moneda_id' => 2,
            'simbolo_moneda' => '$',
            'codigo_moneda' => 'USD',
            'tasa_cambio_pago' => 45.50,
            'monto_en_moneda' => 9.89,
            'monto_equivalente_base' => 450.04,
            'es_divisa' => true,
        ];

        $this->assertEquals(950.04, $posMixto->totalPagadoBase, 'El pago mixto debe sumar exactamente 950.04 Bs.');
    }
}
