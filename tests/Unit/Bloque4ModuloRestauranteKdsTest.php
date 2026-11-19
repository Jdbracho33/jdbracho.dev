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
}
