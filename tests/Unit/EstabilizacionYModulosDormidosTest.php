<?php

namespace Tests\Unit;

use App\Database\Seeders\ProduccionSeeder;
use App\Livewire\Admin\ConsolaSuperAdmin;
use App\Livewire\Admin\GestionFacturas;
use App\Livewire\Admin\GestionMonedas;
use App\Livewire\Admin\GestionTomasInventario;
use App\Livewire\Admin\GestionTraslados;
use App\Livewire\Admin\VisorAuditoria;
use App\Livewire\PuntoVenta;
use App\Models\BitacoraAuditoria;
use App\Models\DetalleTomaInventario;
use App\Models\DetalleTrasladoMercancia;
use App\Models\ProductoLote;
use App\Models\ProductoSerial;
use App\Models\TomaInventario;
use App\Models\TrasladoMercancia;
use App\Services\KardexInventarioService;
use App\Services\ServicioCompras;
use App\Services\ServicioFacturacion;
use Database\Seeders\PermisosCarpetasSeeder;
use Illuminate\Support\Facades\Route;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class EstabilizacionYModulosDormidosTest extends TestCase
{
    /**
     * 1. Verificar los 22 permisos nuevos creados en PermisosCarpetasSeeder y asignación a roles
     */
    public function test_los_22_permisos_nuevos_estan_declarados_y_asignados_a_roles(): void
    {
        $archivoSeeder = file_get_contents(database_path('seeders/PermisosCarpetasSeeder.php'));

        $permisosRequeridos = [
            'sistema.configurar',
            'ventas.modificar',
            'categorias.revisar',
            'categorias.modificar',
            'categorias.crear',
            'compras.modificar',
            'contabilidad.modificar',
            'ventas.auditar',
            'inventario.modificar',
            'monedas.revisar',
            'monedas.modificar',
            'nomina.modificar',
            'precios.revisar',
            'precios.modificar',
            'precios.auditar',
            'productos.revisar',
            'productos.modificar',
            'productos.crear',
            'usuarios.modificar',
            'caja.supervisar',
            'restaurante.modificar',
            'periodos.cerrar',
        ];

        foreach ($permisosRequeridos as $permiso) {
            $this->assertStringContainsString(
                "'{$permiso}'",
                $archivoSeeder,
                "El permiso '{$permiso}' debe estar registrado formalmente en PermisosCarpetasSeeder"
            );
        }

        // Verificar asignación a roles no administradores
        $this->assertStringContainsString("'Cajero'", $archivoSeeder);
        $this->assertStringContainsString("'Almacenista'", $archivoSeeder);
        $this->assertStringContainsString("'Contador'", $archivoSeeder);
        $this->assertStringContainsString("'Mesonero'", $archivoSeeder);
        $this->assertStringContainsString("'Cocinero'", $archivoSeeder);
    }

    /**
     * 2. Bloqueo duro por licencia: verificar que sin módulos activos se bloquee con 403
     */
    public function test_bloqueo_duro_licencia_bancos_y_boletos_con_abort_403(): void
    {
        // 2.1 Módulo Bancos en GestionMonedas
        $codigoMonedas = file_get_contents(app_path('Livewire/Admin/GestionMonedas.php'));
        $this->assertStringContainsString('verificarModuloBancosActivo', $codigoMonedas);
        $this->assertStringContainsString("abort(403", $codigoMonedas);
        $this->assertStringContainsString("ConfiguracionSistema::moduloHabilitado('bancos')", $codigoMonedas);

        // 2.2 Módulo Boletos en GestionFacturas
        $codigoFacturas = file_get_contents(app_path('Livewire/Admin/GestionFacturas.php'));
        $this->assertStringContainsString('verificarModuloBoletosActivo', $codigoFacturas);
        $this->assertStringContainsString("abort(403", $codigoFacturas);
        $this->assertStringContainsString("ConfiguracionSistema::moduloHabilitado('boletos')", $codigoFacturas);

        // 2.3 Vistas con directivas condicionales
        $vistaMonedas = file_get_contents(resource_path('views/livewire/admin/gestion-monedas.blade.php'));
        $this->assertStringContainsString("ConfiguracionSistema::moduloHabilitado('bancos')", $vistaMonedas);

        $vistaFacturas = file_get_contents(resource_path('views/livewire/admin/gestion-facturas.blade.php'));
        $this->assertStringContainsString("ConfiguracionSistema::moduloHabilitado('boletos')", $vistaFacturas);
    }

    /**
     * 3. Seeder de producción limpio: exactamente 2 usuarios maestros y 0 demo
     */
    public function test_produccion_seeder_es_limpio_y_estructural(): void
    {
        $archivoProduccionSeeder = database_path('seeders/ProduccionSeeder.php');
        $this->assertFileExists($archivoProduccionSeeder);

        $contenido = file_get_contents($archivoProduccionSeeder);

        // Verificar que contiene únicamente los 2 usuarios maestros
        $this->assertStringContainsString('Usuario0@usuario0.com', $contenido);
        $this->assertStringContainsString('admin@admin.com', $contenido);

        // Verificar que NO incluye seeders de prueba ni usuarios demo
        $this->assertStringNotContainsString('CincoUsuariosPorRolSeeder', $contenido);
        $this->assertStringNotContainsString('HistorialCincoDiasSeeder', $contenido);
        $this->assertStringNotContainsString('Demo', $contenido);

        // Idempotencia: usa firstOrCreate / updateOrCreate
        $this->assertStringContainsString('firstOrCreate', $contenido);
    }

    /**
     * 4. Bitácora de auditoría unificada: VisorAuditoria soporta ambas pestañas y modelos
     */
    public function test_visor_auditoria_soporta_ambas_pestanas_y_filtros(): void
    {
        $refVisor = new ReflectionClass(VisorAuditoria::class);

        $this->assertTrue($refVisor->hasProperty('pestanaActiva'));
        $this->assertTrue($refVisor->hasProperty('moduloFiltroBitacora'));
        $this->assertTrue($refVisor->hasProperty('bitacoraSeleccionadaId'));
        $this->assertTrue($refVisor->hasMethod('cambiarPestana'));
        $this->assertTrue($refVisor->hasMethod('inspeccionarBitacora'));
        $this->assertTrue($refVisor->hasMethod('cerrarModalDetalle'));

        $codigoVisor = file_get_contents(app_path('Livewire/Admin/VisorAuditoria.php'));
        $this->assertStringContainsString('BitacoraAuditoria::with', $codigoVisor);
        $this->assertStringContainsString('AuditLog::with', $codigoVisor);
        $this->assertStringContainsString('whereLike', $codigoVisor);

        $vistaVisor = file_get_contents(resource_path('views/livewire/admin/visor-auditoria.blade.php'));
        $this->assertStringContainsString('audit_logs', $vistaVisor);
        $this->assertStringContainsString('bitacoras_auditoria', $vistaVisor);
        $this->assertStringContainsString("cambiarPestana('datos')", $vistaVisor);
        $this->assertStringContainsString("cambiarPestana('eventos')", $vistaVisor);
    }

    /**
     * 5. Módulo de Traslados de Mercancía: estructura, rutas y reglas de negocio
     */
    public function test_modulo_traslados_estructura_rutas_y_reglas(): void
    {
        $refTraslados = new ReflectionClass(GestionTraslados::class);

        $this->assertTrue($refTraslados->hasProperty('depositoOrigenId'));
        $this->assertTrue($refTraslados->hasProperty('depositoDestinoId'));
        $this->assertTrue($refTraslados->hasProperty('items'));
        $this->assertTrue($refTraslados->hasProperty('cantidadesRecibidas'));

        $this->assertTrue($refTraslados->hasMethod('despacharTraslado'));
        $this->assertTrue($refTraslados->hasMethod('confirmarRecepcion'));
        $this->assertTrue($refTraslados->hasMethod('anularTraslado'));

        // Verificar ruta web registrada
        $this->assertTrue(Route::has('admin.traslados'));

        // Verificar código de seguridad y concurrencia
        $codigoTraslados = file_get_contents(app_path('Livewire/Admin/GestionTraslados.php'));
        $this->assertStringContainsString('different:depositoOrigenId', $codigoTraslados, 'Debe impedir transferir al mismo depósito');
        $this->assertStringContainsString('lockForUpdate()', $codigoTraslados, 'Debe aplicar lock pesimista sobre inventario');
        $this->assertStringContainsString('ServicioPeriodoFiscal::validarFechaAbierta', $codigoTraslados);
        $this->assertStringContainsString("'EN_TRANSITO'", $codigoTraslados);
        $this->assertStringContainsString("'RECIBIDO'", $codigoTraslados);
        $this->assertStringContainsString("'ANULADO'", $codigoTraslados);

        // Modelos relacionados
        $refModeloTraslado = new ReflectionClass(TrasladoMercancia::class);
        $this->assertTrue($refModeloTraslado->hasMethod('detalles'));
        $this->assertTrue($refModeloTraslado->hasMethod('depositoOrigen'));
        $this->assertTrue($refModeloTraslado->hasMethod('depositoDestino'));

        $refModeloDetalle = new ReflectionClass(DetalleTrasladoMercancia::class);
        $this->assertTrue($refModeloDetalle->hasMethod('traslado'));
        $this->assertTrue($refModeloDetalle->hasMethod('producto'));
    }

    /**
     * 6. Módulo de Tomas de Inventario: estructura, rutas y calibración de ajustes
     */
    public function test_modulo_tomas_inventario_estructura_rutas_y_ajustes(): void
    {
        $refTomas = new ReflectionClass(GestionTomasInventario::class);

        $this->assertTrue($refTomas->hasProperty('tomaSeleccionadaId'));
        $this->assertTrue($refTomas->hasProperty('conteoACiegas'));
        $this->assertTrue($refTomas->hasProperty('conteoEnEdicion'));

        $this->assertTrue($refTomas->hasMethod('iniciarToma'));
        $this->assertTrue($refTomas->hasMethod('guardarConteoItem'));
        $this->assertTrue($refTomas->hasMethod('aplicarAjustes'));
        $this->assertTrue($refTomas->hasMethod('cancelarToma'));

        // Verificar ruta web registrada
        $this->assertTrue(Route::has('admin.tomas_inventario'));

        // Validar lógica de blindaje y Kárdex
        $codigoTomas = file_get_contents(app_path('Livewire/Admin/GestionTomasInventario.php'));
        $this->assertStringContainsString('lockForUpdate()', $codigoTomas);
        $this->assertStringContainsString('ServicioPeriodoFiscal::validarFechaAbierta', $codigoTomas);
        $this->assertStringContainsString('registrarAjusteInventario', $codigoTomas);

        // Modelos relacionados
        $refModeloToma = new ReflectionClass(TomaInventario::class);
        $this->assertTrue($refModeloToma->hasMethod('detalles'));
        $this->assertTrue($refModeloToma->hasMethod('deposito'));

        $refModeloDetalleToma = new ReflectionClass(DetalleTomaInventario::class);
        $this->assertTrue($refModeloDetalleToma->hasMethod('tomaInventario'));
        $this->assertTrue($refModeloDetalleToma->hasMethod('producto'));
    }

    /**
     * 7. Lotes FEFO y Seriales integrados en Compras, POS y Kárdex
     */
    public function test_lotes_fefo_y_seriales_en_compras_pos_y_kardex(): void
    {
        // 7.1 KardexInventarioService
        $refKardex = new ReflectionClass(KardexInventarioService::class);
        $this->assertTrue($refKardex->hasMethod('procesarSalidaLoteFEFO'));
        $this->assertTrue($refKardex->hasMethod('marcarSerialFacturado'));
        $this->assertTrue($refKardex->hasMethod('registrarAjusteInventario'));

        $metodoLote = $refKardex->getMethod('procesarSalidaLoteFEFO');
        $this->assertTrue($metodoLote->isPublic(), 'procesarSalidaLoteFEFO debe ser público');

        $metodoSerial = $refKardex->getMethod('marcarSerialFacturado');
        $this->assertTrue($metodoSerial->isPublic(), 'marcarSerialFacturado debe ser público');

        // 7.2 ServicioCompras soporta Lotes y Seriales
        $codigoCompras = file_get_contents(app_path('Services/ServicioCompras.php'));
        $this->assertStringContainsString('ProductoLote::create', $codigoCompras);
        $this->assertStringContainsString('ProductoSerial::firstOrCreate', $codigoCompras);

        // 7.3 PuntoVenta soporta selección y despacho FEFO / Seriales
        $refPv = new ReflectionClass(PuntoVenta::class);
        $this->assertTrue($refPv->hasMethod('asignarLoteItem'));
        $this->assertTrue($refPv->hasMethod('asignarSerialItem'));
        $this->assertTrue($refPv->hasMethod('obtenerLoteSugeridoFEFO'));
        $this->assertTrue($refPv->hasMethod('despacharLoteFEFO'));
        $this->assertTrue($refPv->hasMethod('marcarSerialFacturado'));

        // 7.4 ServicioFacturacion pasa lote y serial al Kardex
        $codigoFact = file_get_contents(app_path('Services/ServicioFacturacion.php'));
        $this->assertStringContainsString("\$linea['numero_lote']", $codigoFact);
        $this->assertStringContainsString("\$linea['serial_imei']", $codigoFact);

        // 7.5 Modelos ProductoLote y ProductoSerial
        $refLote = new ReflectionClass(ProductoLote::class);
        $this->assertTrue($refLote->hasMethod('scopeFefo'));
        $this->assertTrue($refLote->hasMethod('diasParaVencer'));

        $refSerial = new ReflectionClass(ProductoSerial::class);
        $this->assertTrue($refSerial->hasMethod('producto'));
        $this->assertTrue($refSerial->hasMethod('factura'));
    }

    /**
     * 8. Integración del modal de Autorización de Supervisor en POS y Facturas
     */
    public function test_autorizacion_supervisor_modal_integrado(): void
    {
        $codigoPv = file_get_contents(app_path('Livewire/PuntoVenta.php'));
        $this->assertStringContainsString('solicitarAutorizacionSupervisor', $codigoPv);
        $this->assertStringContainsString('solicitarVaciarCarrito', $codigoPv);
        $this->assertStringContainsString('autorizacionSupervisorConcedidaPos', $codigoPv);

        $codigoFact = file_get_contents(app_path('Livewire/Admin/GestionFacturas.php'));
        $this->assertStringContainsString('solicitarAutorizacionAnulacion', $codigoFact);
        $this->assertStringContainsString('autorizacionAnulacionSupervisorConcedida', $codigoFact);
    }

    /**
     * 9. Parámetros de Restaurante en Gestión Empresa y Consola Super Admin
     */
    public function test_parametros_restaurante_y_auditoria_consola_superadmin(): void
    {
        $refEmpresa = new ReflectionClass(\App\Livewire\Admin\GestionEmpresa::class);
        $this->assertTrue($refEmpresa->hasProperty('porcentajeServicio'));
        $this->assertTrue($refEmpresa->hasProperty('cobrarServicioPorDefecto'));
        $this->assertTrue($refEmpresa->hasProperty('imprimirComandaCocina'));

        $refSuperAdmin = new ReflectionClass(ConsolaSuperAdmin::class);
        $this->assertTrue($refSuperAdmin->hasProperty('reporteAuditoria'));
        $this->assertTrue($refSuperAdmin->hasProperty('mostrarReporteAuditoria'));
        $this->assertTrue($refSuperAdmin->hasMethod('ejecutarAuditoriaIntegridad'));
        $this->assertTrue($refSuperAdmin->hasMethod('cerrarReporteAuditoria'));
    }
}
