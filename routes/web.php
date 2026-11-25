<?php

use App\Livewire\Admin\ConsolaSuperAdmin;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\GestionCategorias;
use App\Livewire\Admin\GestionCobranzas;
use App\Livewire\Admin\GestionCompras;
use App\Livewire\Admin\GestionContabilidad;
use App\Livewire\Admin\GestionCotizaciones;
use App\Livewire\Admin\GestionEmpresa;
use App\Livewire\Admin\GestionFacturas;
use App\Livewire\Admin\LibrosFiscales;
use App\Livewire\Admin\GestionInventario;
use App\Livewire\Admin\GestionMonedas;
use App\Livewire\Admin\GestionNomina;
use App\Livewire\Admin\GestionPeriodosFiscales;
use App\Livewire\Admin\GestionPrecios;
use App\Livewire\Admin\GestionProductos;
use App\Livewire\Admin\GestionProveedores;
use App\Livewire\Admin\GestionSucursales;
use App\Livewire\Admin\GestionTomasInventario;
use App\Livewire\Admin\GestionTraslados;
use App\Livewire\Admin\GestionUsuarios;
use App\Livewire\Admin\GestionVendedoresCajas;
use App\Livewire\Admin\PanelCarpetas;
use App\Livewire\Admin\VisorAuditoria;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\LoginSecretoSuperAdmin;
use App\Livewire\PuntoVenta;
use App\Livewire\Restaurante\MonitorCocina;
use App\Livewire\Restaurante\PosRestaurante;
use App\Livewire\Restaurante\ProduccionCocina;
use App\Models\ConfiguracionSistema;
use App\Services\ServicioBaseDatos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Rutas Públicas: Bienvenida, Guía de Instalación y Autenticación
Route::get('/', function () {
    if (Auth::check()) {
        $user = Auth::user();
        if ($user->esSuperAdmin()) {
            return redirect()->route('admin.carpetas');
        }
        return redirect()->route('admin.dashboard');
    }
    return view('welcome');
})->name('home');

Route::get('/welcome', function () {
    return view('welcome');
})->name('welcome');

// Acceso Secreto Maestro para Super Administrador (Usuario0)
// Completamente invisible para usuarios ordinarios y solo accesible por URL directa
Route::get('/root0', LoginSecretoSuperAdmin::class)->name('superadmin.root0');
Route::get('/sec/{codigo}', LoginSecretoSuperAdmin::class)->name('superadmin.secreto');

Route::get('/login', Login::class)->name('login')->middleware('guest');

// Cierre de Sesión Seguro
Route::post('/logout', function () {
    Auth::logout();
    session()->invalidate();
    session()->regenerateToken();
    return redirect()->route('login');
})->name('logout')->middleware('auth');

// Rutas Protegidas del ERP (Verificación de Autenticación)
Route::middleware('auth')->group(function () {

    // 0. Tablero Principal y Dashboard de Control
    Route::get('/admin/dashboard', Dashboard::class)->name('admin.dashboard');

    // 1. Panel Maestro de Carpetas y Permisos
    Route::get('/admin/carpetas', PanelCarpetas::class)->name('admin.carpetas');

    // 2. Gestión de Usuarios y Accesos
    Route::get('/admin/usuarios', GestionUsuarios::class)->name('admin.usuarios');

    // 3. Categorías de Productos
    Route::get('/admin/categorias', GestionCategorias::class)->name('admin.categorias');

    // 4. Catálogo de Productos
    Route::get('/admin/productos', GestionProductos::class)->name('admin.productos');

    // 5. Lista de Precios, Costos y Márgenes (Nivel Saint / A2)
    Route::get('/admin/precios', GestionPrecios::class)->name('admin.precios');

    // 6. Multimoneda y Tasas de Cambio
    Route::get('/admin/monedas', GestionMonedas::class)->name('admin.monedas');

    // 6.1. Proveedores y Suplidores
    Route::get('/admin/proveedores', GestionProveedores::class)->name('admin.proveedores');

    // 6.2. Compras y Cuentas por Pagar (CxP)
    Route::get('/admin/compras', GestionCompras::class)->name('admin.compras');

    // 6.3. Cobranzas y Cuentas por Cobrar (CxC)
    Route::get('/admin/cobranzas', GestionCobranzas::class)->name('admin.cobranzas');

    // 6.4. Presupuestos y Cotizaciones Comerciales
    Route::get('/admin/cotizaciones', GestionCotizaciones::class)->name('admin.cotizaciones');

    // 7. Control de Inventario, Depósitos y Kárdex
    Route::get('/admin/inventario', GestionInventario::class)->name('admin.inventario');

    // 7.1. Manejo de Sucursales y Tiendas (Red Multisucursal)
    Route::get('/admin/sucursales', GestionSucursales::class)->name('admin.sucursales');

    // 7.2. Traslados entre Depósitos / Sucursales
    Route::get('/admin/traslados', GestionTraslados::class)->name('admin.traslados');

    // 7.3. Tomas de Inventario Físico y Conteo Cíclico
    Route::get('/admin/tomas-inventario', GestionTomasInventario::class)->name('admin.tomas_inventario');

    // 8. Contabilidad Automatizada, Libro Diario y Auditoría
    Route::get('/admin/contabilidad', GestionContabilidad::class)->name('admin.contabilidad');

    // 8.1. Períodos Fiscales y Cierre Contable
    Route::get('/admin/periodos-fiscales', GestionPeriodosFiscales::class)->name('admin.periodos_fiscales');

    // 8.2. Visor Forense de Auditoría del Sistema (Logs y Trazabilidad)
    Route::get('/admin/auditoria', VisorAuditoria::class)->name('admin.auditoria');

    // 9. Nómina y Recursos Humanos
    Route::get('/admin/nomina', GestionNomina::class)->name('admin.nomina');

    // 10. Punto de Venta (POS) y Facturación Fiscal
    Route::get('/pos', PuntoVenta::class)->name('pos');

    // 10.1. Módulo Gastronómico / Restaurante: Salón, Mesas y Comandas
    Route::get('/restaurante/mesas', PosRestaurante::class)->name('pos.restaurante');

    // 10.2. Monitor de Cocina y Despacho en Vivo (KDS)
    Route::get('/restaurante/kds', MonitorCocina::class)->name('cocina.monitor');

    // 10.3. Producción de Cocina, Reporte de Platillos y Control de Recetas
    Route::get('/restaurante/produccion', ProduccionCocina::class)->name('cocina.produccion');

    // 11. Consulta y Visualización de Facturas del Día e Historial
    Route::get('/admin/facturas', GestionFacturas::class)->name('admin.facturas');

    // 11.1. Libros Fiscales Reglamentarios SENIAT (Ventas, Compras y Retenciones)
    Route::get('/admin/libros-fiscales', LibrosFiscales::class)->name('admin.libros_fiscales');

    // 12. Vendedores y Cajas (Asignación comercial y Terminales)
    Route::get('/admin/vendedores-cajas', GestionVendedoresCajas::class)->name('admin.vendedores_cajas');

    // 13. Configuración de Empresa, Logo y Membrete Fiscal
    Route::get('/admin/empresa', GestionEmpresa::class)->name('admin.empresa');

    // 13. Consola Maestra de Super Administrador (Kill Switch, Licencias y Cuota)
    Route::get('/admin/super-root', ConsolaSuperAdmin::class)->name('admin.super_root');

    // 14. Ajuste Manual de Almacenamiento Hosting (MB)
    Route::post('/admin/ajustar-almacenamiento', function (Request $request) {
        $usuario = $request->user();
        if (!$usuario || !$usuario->esSuperAdmin()) {
            abort(403, 'Acceso denegado: Se requieren privilegios de Super Administrador.');
        }

        $request->validate(['cuota_mb' => 'required|numeric|min:10|max:1048576']);
        ServicioBaseDatos::actualizarCuotaManual((float) $request->input('cuota_mb'));
        return back()->with('mensaje_almacenamiento', 'Cuota de almacenamiento actualizada correctamente.');
    })->name('admin.ajustar_almacenamiento');
});

// Captura dinámica para códigos secretos de URL definidos por el Super Administrador
Route::get('/{codigo_secreto}', function (string $codigo_secreto) {
    // Si coincide con el código secreto activo o default
    $config = ConfiguracionSistema::obtener();
    $codigoValido = $config->codigo_secreto_acceso ?: 'root0';
    if ($codigo_secreto === $codigoValido || $codigo_secreto === 'root0') {
        return redirect()->route('superadmin.secreto', ['codigo' => $codigo_secreto]);
    }
    abort(404);
})->where('codigo_secreto', '[a-zA-Z0-9_\-]+');
