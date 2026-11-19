<?php

namespace Tests\Unit;

use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\GestionProductos;
use App\Livewire\Admin\PanelCarpetas;
use App\Livewire\PuntoVenta;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PermisosCarpetasSeeder;
use Livewire\WithFileUploads;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class Bloque2RefactorizacionYUXTest extends TestCase
{
    /**
     * TEST 1: Verificar que los modelos Eloquent retiraron las mutaciones DDL Schema::table
     * en su ciclo de vida y existe la migración formal idempotente.
     */
    public function test_modelos_sin_llamadas_ddl_en_ciclo_de_vida(): void
    {
        // Usuario
        $usuarioSource = file_get_contents(app_path('Models/Usuario.php'));
        $this->assertStringNotContainsString("obtenerSucursalActualId(): int\n    {\n        self::asegurarColumnaDepositoId()", $usuarioSource);
        $this->assertStringNotContainsString("establecerSucursalActiva(int \$depositoId): void\n    {\n        self::asegurarColumnaDepositoId()", $usuarioSource);

        // Deposito
        $depositoSource = file_get_contents(app_path('Models/Deposito.php'));
        $this->assertStringNotContainsString("sucursalesActivas(): Collection\n    {\n        self::asegurarColumnasSucursal()", $depositoSource);
        $this->assertStringNotContainsString("sucursalesExternas(int \$depositoActualId): Collection\n    {\n        self::asegurarColumnasSucursal()", $depositoSource);

        // ConfiguracionSistema
        $configSource = file_get_contents(app_path('Models/ConfiguracionSistema.php'));
        $this->assertStringNotContainsString("obtener(): self\n    {\n        self::asegurarColumnasDistribuidor()", $configSource);
        $this->assertStringNotContainsString("marcarSincronizacionExitosa(?\DateTimeInterface \$fecha = null): void\n    {\n        try {\n            self::asegurarColumnasTasa()", $configSource);

        // Caja
        $cajaSource = file_get_contents(app_path('Models/Caja.php'));
        $this->assertStringNotContainsString("obtenerCajaPorDefecto(): ?self\n    {\n        try {\n            self::asegurarTablaExiste()", $cajaSource);

        // Migración formal idempotente
        $migracionPath = database_path('migrations/2026_01_01_000029_asegurar_integridad_estructural_idempotente.php');
        $this->assertFileExists($migracionPath);
        $migracionSource = file_get_contents($migracionPath);
        $this->assertStringContainsString("Schema::hasTable('cajas')", $migracionSource);
        $this->assertStringContainsString("Schema::hasColumn('usuarios', 'deposito_id')", $migracionSource);
        $this->assertStringContainsString("Schema::hasColumn('depositos', 'es_sucursal')", $migracionSource);
        $this->assertStringContainsString("Schema::hasColumn('configuracion_sistema', 'limite_usuarios')", $migracionSource);
    }

    /**
     * TEST 2: Optimización de consultas y RAM en el Dashboard.
     */
    public function test_dashboard_consultas_agregadas_y_grafico_optimizado(): void
    {
        $dashboardSource = file_get_contents(app_path('Livewire/Admin/Dashboard.php'));

        // Ya no debe cargar todo el catálogo en RAM con with(['existencias', 'categoria'])->get()
        $this->assertStringNotContainsString("Producto::with(['existencias', 'categoria'])->where('activo', true)->get()", $dashboardSource);

        // Debe realizar consulta agregada directa con JOIN y SUM
        $this->assertStringContainsString("DB::table('productos')", $dashboardSource);
        $this->assertStringContainsString("join('inventario_depositos'", $dashboardSource);
        $this->assertStringContainsString("SUM(inventario_depositos.cantidad_disponible", $dashboardSource);

        // El gráfico de 7 días debe usar consulta agrupada única con whereBetween
        $this->assertStringContainsString("whereBetween('created_at', [\$inicio7Dias, \$fin7Dias])", $dashboardSource);
        $this->assertStringContainsString("DATE(created_at)", $dashboardSource);
        $this->assertStringNotContainsString("whereDate('created_at', \$fechaDiaStr)\n                ->selectRaw('SUM(total_neto_moneda_base)", $dashboardSource);
    }

    /**
     * TEST 3: Panel de Carpetas no ejecuta escrituras redundantes en mount() y usa Seeder.
     */
    public function test_panel_carpetas_escrituras_optimizadas_y_seeder(): void
    {
        $carpetasSource = file_get_contents(app_path('Livewire/Admin/PanelCarpetas.php'));

        // En mount() solo se debe sincronizar si Permiso::count() === 0
        $this->assertStringContainsString('Permiso::count() === 0', $carpetasSource);

        // PermisosCarpetasSeeder existe y está registrado en DatabaseSeeder
        $this->assertTrue(class_exists(PermisosCarpetasSeeder::class));
        $databaseSeederSource = file_get_contents(database_path('seeders/DatabaseSeeder.php'));
        $this->assertStringContainsString('PermisosCarpetasSeeder::class', $databaseSeederSource);
    }

    /**
     * TEST 4: Mejoras UX - Buscador predictivo en Punto de Venta.
     */
    public function test_buscador_predictivo_punto_venta(): void
    {
        $refClass = new ReflectionClass(PuntoVenta::class);

        $this->assertTrue($refClass->hasProperty('mostrarResultadosClientes'));
        $this->assertTrue($refClass->hasMethod('updatedCedulaBusqueda'));
        $this->assertTrue($refClass->hasMethod('getClientesSugeridosProperty'));
        $this->assertTrue($refClass->hasMethod('seleccionarClienteSugerido'));
        $this->assertTrue($refClass->hasMethod('cerrarResultadosClientes'));

        $bladeSource = file_get_contents(resource_path('views/livewire/punto-venta.blade.php'));
        $this->assertStringContainsString('clientesSugeridos', $bladeSource);
        $this->assertStringContainsString('seleccionarClienteSugerido', $bladeSource);
        $this->assertStringContainsString('wire:model.live.debounce', $bladeSource);
    }

    /**
     * TEST 5: Mejoras UX - Subida real de imágenes de productos con WithFileUploads.
     */
    public function test_subida_imagenes_gestion_productos(): void
    {
        $refClass = new ReflectionClass(GestionProductos::class);

        $traits = class_uses_recursive(GestionProductos::class);
        $this->assertContains(WithFileUploads::class, $traits, 'GestionProductos debe utilizar el trait WithFileUploads');

        $this->assertTrue($refClass->hasProperty('archivoImagen'));

        $bladeSource = file_get_contents(resource_path('views/livewire/admin/gestion-productos.blade.php'));
        $this->assertStringContainsString('wire:model="archivoImagen"', $bladeSource);
        $this->assertStringContainsString('temporaryUrl()', $bladeSource);
        $this->assertStringContainsString('wire:loading wire:target="archivoImagen"', $bladeSource);
    }

    /**
     * TEST 6: Mejoras UX - Centro de notificaciones persistente en Layout (localStorage + Alpine.js).
     */
    public function test_centro_notificaciones_persistente_en_layout(): void
    {
        $layoutSource = file_get_contents(resource_path('views/components/layouts/app.blade.php'));

        $this->assertStringContainsString('erp_historial_alertas', $layoutSource);
        $this->assertStringContainsString("localStorage.getItem('erp_historial_alertas')", $layoutSource);
        $this->assertStringContainsString("localStorage.setItem('erp_historial_alertas'", $layoutSource);
        $this->assertStringContainsString("window.addEventListener('alerta'", $layoutSource);
        $this->assertStringContainsString('Centro de Notificaciones', $layoutSource);
        $this->assertStringContainsString('noLeidas', $layoutSource);
    }

    /**
     * TEST 7: Mejoras UX POS - Autocompletado tipo Select, Vitrina estilo Modal y Resumen Fiscal angosto.
     */
    public function test_pos_buscador_tipo_select_y_vitrina_modal_y_resumen_angosto(): void
    {
        $refClass = new ReflectionClass(PuntoVenta::class);

        $this->assertTrue($refClass->hasProperty('mostrarModalVitrina'));
        $this->assertTrue($refClass->hasMethod('abrirModalVitrina'));
        $this->assertTrue($refClass->hasMethod('cerrarModalVitrina'));
        $this->assertTrue($refClass->hasMethod('toggleModalVitrina'));
        $this->assertTrue($refClass->hasMethod('seleccionarProductoDeSelect'));

        $bladeSource = file_get_contents(resource_path('views/livewire/punto-venta.blade.php'));

        // Autocompletado tipo Select
        $this->assertStringContainsString('seleccionarProductoDeSelect', $bladeSource);
        $this->assertStringContainsString('select-prod-', $bladeSource);
        $this->assertStringContainsString('productos encontrados', $bladeSource);

        // Botón Vitrina al lado del buscador y Modal de Vitrina
        $this->assertStringContainsString('abrirModalVitrina', $bladeSource);
        $this->assertStringContainsString('mostrarModalVitrina', $bladeSource);
        $this->assertStringContainsString('Vitrina de Productos', $bladeSource);

        // Resumen fiscal angosto y columna principal ampliada
        $this->assertStringContainsString('lg:flex-1', $bladeSource);
        $this->assertStringContainsString('lg:w-72 xl:w-80', $bladeSource);
    }

    /**
     * TEST 8: Panel de Carpetas incluye Super Administrador entre los roles gestionados.
     */
    public function test_panel_carpetas_incluye_super_administrador(): void
    {
        $carpetasSource = file_get_contents(app_path('Livewire/Admin/PanelCarpetas.php'));
        $bladeSource = file_get_contents(resource_path('views/livewire/admin/panel-carpetas.blade.php'));

        // No debe excluir Super Administrador en la consulta de roles y debe permitir su acceso en mount
        $this->assertStringNotContainsString("where('nombre', '!=', 'Super Administrador')", $carpetasSource);
        $this->assertStringContainsString('esSuperAdmin()', $carpetasSource);

        // La vista Blade debe contener la insignia y soporte para Super Administrador
        $this->assertStringContainsString('Super Administrador', $bladeSource);
        $this->assertStringContainsString('Rol Maestro Supremo', $bladeSource);
    }
}
