<?php

namespace Tests\Unit;

use App\Livewire\Admin\ConsolaSuperAdmin;
use App\Livewire\Admin\GestionCategorias;
use App\Livewire\Admin\GestionCobranzas;
use App\Livewire\Admin\GestionCompras;
use App\Livewire\Admin\GestionContabilidad;
use App\Livewire\Admin\GestionCotizaciones;
use App\Livewire\Admin\GestionFacturas;
use App\Livewire\Admin\GestionInventario;
use App\Livewire\Admin\GestionMonedas;
use App\Livewire\Admin\GestionNomina;
use App\Livewire\Admin\GestionPeriodosFiscales;
use App\Livewire\Admin\GestionPrecios;
use App\Livewire\Admin\GestionProductos;
use App\Livewire\Admin\GestionProveedores;
use App\Livewire\Admin\GestionSucursales;
use App\Livewire\Admin\GestionUsuarios;
use App\Livewire\Admin\GestionVendedoresCajas;
use App\Livewire\Admin\PanelCarpetas;
use App\Livewire\Admin\VisorAuditoria;
use App\Livewire\Componentes\AutorizacionSupervisorModal;
use App\Livewire\PuntoVenta;
use App\Livewire\Restaurante\MonitorCocina;
use App\Livewire\Restaurante\PosRestaurante;
use App\Models\Producto;
use App\Models\Usuario;
use Livewire\Attributes\Locked;
use ReflectionClass;
use Tests\TestCase;

/**
 * Suite de Pruebas Unitarias para el Bloque 7:
 * Auditoría Integral, Depuración Crítica y Refinamiento Profesional.
 */
class Bloque7AuditoriaIntegralYRefinamientoTest extends TestCase
{
    /**
     * TEST 1: Eliminación total de puertas traseras de PIN de supervisor ('1234', 'admin123', 'Usuario0').
     */
    public function test_eliminacion_puertas_traseras_pin_autorizacion(): void
    {
        $archivoModal = file_get_contents(app_path('Livewire/Componentes/AutorizacionSupervisorModal.php'));
        $archivoFacturas = file_get_contents(app_path('Livewire/Admin/GestionFacturas.php'));

        $this->assertStringNotContainsString("'1234'", $archivoModal, 'AutorizacionSupervisorModal no debe contener PIN hardcoded 1234');
        $this->assertStringNotContainsString("'admin123'", $archivoModal, 'AutorizacionSupervisorModal no debe contener PIN hardcoded admin123');
        $this->assertStringNotContainsString("'1234'", $archivoFacturas, 'GestionFacturas no debe contener PIN hardcoded 1234');
        $this->assertStringNotContainsString("'admin123'", $archivoFacturas, 'GestionFacturas no debe contener PIN hardcoded admin123');
        $this->assertStringNotContainsString("'Usuario0'", $archivoFacturas, 'GestionFacturas no debe contener contraseña hardcoded Usuario0');

        $usuario = new Usuario();
        $usuario->pin_autorizacion = bcrypt('9876');
        $this->assertFalse($usuario->verificarPinAutorizacion('1234'), 'Debe rechazar PIN 1234 si el real es 9876');
        $this->assertTrue($usuario->verificarPinAutorizacion('9876'), 'Debe validar el PIN hashed correctamente');
    }

    /**
     * TEST 2: Bloqueo de anulación de factura cuando la cuenta por cobrar ya posee abonos aplicados.
     */
    public function test_bloqueo_anulacion_factura_con_abonos_cxc(): void
    {
        $archivoServicio = file_get_contents(app_path('Services/ServicioFacturacion.php'));

        $this->assertStringContainsString('monto_abonado > 0.001', $archivoServicio, 'Debe verificar monto_abonado en CxC antes de anular');
        $this->assertStringContainsString('abonos()->exists()', $archivoServicio, 'Debe verificar existencia de abonos en CxC');
        $this->assertStringContainsString('porque posee abonos registrados en cuentas por cobrar', $archivoServicio);
    }

    /**
     * TEST 3: Bloqueo de anulación de compra cuando hay abonos en CxP o cuando el stock disponible es insuficiente.
     */
    public function test_bloqueo_anulacion_compra_con_abonos_cxp_y_stock_insuficiente(): void
    {
        $archivoServicio = file_get_contents(app_path('Services/ServicioCompras.php'));

        $this->assertStringContainsString('monto_abonado > 0.001', $archivoServicio, 'Debe verificar monto_abonado en CxP');
        $this->assertStringContainsString('abonos()->exists()', $archivoServicio, 'Debe verificar si existen abonos en CxP');
        $this->assertStringContainsString('porque la cuenta por pagar ya registra abonos o pagos efectuados al proveedor', $archivoServicio);
        $this->assertStringContainsString('no cuenta con suficiente existencia en el depósito', $archivoServicio, 'Debe verificar stock disponible antes de restar en anulación');
    }

    /**
     * TEST 4: Generación atómica de correlativos fiscales sin usar Str::random ni max('id') + 1.
     */
    public function test_correlativos_fiscales_atomicos_reemplazan_str_random(): void
    {
        $archivoCompras = file_get_contents(app_path('Services/ServicioCompras.php'));
        $archivoCotizaciones = file_get_contents(app_path('Livewire/Admin/GestionCotizaciones.php'));
        $archivoInventario = file_get_contents(app_path('Livewire/Admin/GestionInventario.php'));

        $this->assertStringContainsString("CorrelativoFiscal::obtenerSiguienteCorrelativo('MOVIMIENTO_INVENTARIO')", $archivoCompras);
        $this->assertStringContainsString("CorrelativoFiscal::obtenerSiguienteCorrelativo('COTIZACION')", $archivoCotizaciones);
        $this->assertStringContainsString("CorrelativoFiscal::obtenerSiguienteCorrelativo('MOVIMIENTO_INVENTARIO')", $archivoInventario);
    }

    /**
     * TEST 5: Protección de integridad referencial en modelo Producto ante borrado físico con historial.
     */
    public function test_bloqueo_borrado_producto_con_historial_movimientos(): void
    {
        $archivoProducto = file_get_contents(app_path('Models/Producto.php'));

        $this->assertStringContainsString('static::deleting', $archivoProducto, 'Debe registrar hook deleting en Producto');
        $this->assertStringContainsString('detallesFactura()->exists()', $archivoProducto);
        $this->assertStringContainsString('detallesCompra()->exists()', $archivoProducto);
        $this->assertStringContainsString('detallesMovimientosInventario()->exists()', $archivoProducto);
        $this->assertStringContainsString('No se puede eliminar el producto', $archivoProducto);
    }

    /**
     * TEST 6: Atributos #[Locked] en propiedades sensibles de componentes Livewire.
     */
    public function test_proteccion_propiedades_locked_en_componentes_livewire(): void
    {
        $componentesYPropiedades = [
            GestionFacturas::class => ['facturaParaAnularId', 'facturaSeleccionadaId'],
            GestionCotizaciones::class => ['cotizacionIdEdicion'],
            GestionCobranzas::class => ['cxcSeleccionadaId', 'clienteEstadoCuentaId'],
            GestionCompras::class => ['cxpSeleccionadaId'],
            GestionCategorias::class => ['categoriaIdEdicion'],
            GestionProveedores::class => ['proveedorIdEdicion'],
            GestionInventario::class => ['productoStockId', 'productoMultisucursalId'],
            GestionProductos::class => ['productoIdEdicion'],
            GestionPrecios::class => ['productoIdEdicion'],
            GestionSucursales::class => ['sucursalIdEdicion', 'sucursalDetalleId'],
            GestionVendedoresCajas::class => ['vendedorIdEdicion', 'cajaIdEdicion', 'arqueoSeleccionadoId'],
            GestionNomina::class => ['empleadoIdEdicion'],
            GestionContabilidad::class => ['comprobanteSeleccionadoId'],
            PosRestaurante::class => ['mesaSeleccionadaId', 'comandaActivaId', 'zonaSeleccionadaId'],
            MonitorCocina::class => ['comandaImpresionId'],
            VisorAuditoria::class => ['logSeleccionadoId'],
            GestionPeriodosFiscales::class => ['mesCierre', 'mesReapertura'],
            GestionUsuarios::class => ['usuarioIdEdicion', 'usuarioPermisosId'],
            AutorizacionSupervisorModal::class => ['accion', 'tituloAccion'],
        ];

        foreach ($componentesYPropiedades as $clase => $propiedades) {
            $ref = new ReflectionClass($clase);
            foreach ($propiedades as $propiedad) {
                $this->assertTrue($ref->hasProperty($propiedad), "La propiedad {$propiedad} debe existir en {$clase}");
                $propRef = $ref->getProperty($propiedad);
                $attrs = $propRef->getAttributes(Locked::class);
                $this->assertNotEmpty($attrs, "La propiedad \${$propiedad} en {$clase} debe tener el atributo #[Locked]");
            }
        }
    }

    /**
     * TEST 7: Blindaje contra escalada de privilegios a Super Administrador.
     */
    public function test_blindaje_anti_escalada_en_gestion_usuarios_y_panel_carpetas(): void
    {
        $archivoUsuarios = file_get_contents(app_path('Livewire/Admin/GestionUsuarios.php'));
        $archivoCarpetas = file_get_contents(app_path('Livewire/Admin/PanelCarpetas.php'));
        $archivoPeriodos = file_get_contents(app_path('Livewire/Admin/GestionPeriodosFiscales.php'));
        $archivoConsola = file_get_contents(app_path('Livewire/Admin/ConsolaSuperAdmin.php'));

        $this->assertStringContainsString('Únicamente el Super Administrador puede asignar el rol de Super Administrador', $archivoUsuarios);
        $this->assertStringContainsString('Solo un Super Administrador puede modificar los permisos del rol Super Administrador', $archivoCarpetas);
        $this->assertStringContainsString('esSuperAdmin', $archivoPeriodos, 'Reapertura fiscal exige esSuperAdmin');
        $this->assertStringContainsString('public function boot', $archivoConsola, 'Consola SuperAdmin debe validar en cada petición con boot()');
    }

    /**
     * TEST 8: Bloqueo de Cierre Z definitivo si existen productos en el carrito o tickets en espera.
     */
    public function test_bloqueo_cierre_z_con_carrito_activo_o_tickets_en_espera(): void
    {
        $archivoPos = file_get_contents(app_path('Livewire/PuntoVenta.php'));

        $this->assertStringContainsString('DEFINITIVO_CIERRE_Z', $archivoPos);
        $this->assertStringContainsString('carrito', $archivoPos);
        $this->assertStringContainsString('tickets_en_espera', $archivoPos);
        $this->assertStringContainsString('No puede ejecutar el Cierre Z definitivo mientras existan productos pendientes en el carrito', $archivoPos);
        $this->assertStringContainsString('Existen tickets o ventas en espera pendientes en esta caja', $archivoPos);
    }

    /**
     * TEST 9: Resolución dinámica de métodos de pago en restaurante sin IDs fijos.
     */
    public function test_resolucion_dinamica_metodos_pago_restaurante(): void
    {
        $archivoPosRestaurante = file_get_contents(app_path('Livewire/Restaurante/PosRestaurante.php'));

        $this->assertStringContainsString("MetodoPago::where('codigo', 'DIVISAS_USD')", $archivoPosRestaurante);
        $this->assertStringContainsString("MetodoPago::where('codigo', 'EFECTIVO_BS')", $archivoPosRestaurante);
        $this->assertStringContainsString("MetodoPago::where('codigo', 'PAGO_MOVIL')", $archivoPosRestaurante);
        $this->assertStringContainsString("MetodoPago::where('codigo', 'PUNTO_DE_VENTA')", $archivoPosRestaurante);
    }
}
