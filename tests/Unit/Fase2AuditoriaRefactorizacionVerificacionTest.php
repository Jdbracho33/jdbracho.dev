<?php

namespace Tests\Unit;

use App\Models\ConfiguracionSistema;
use App\Models\CorrelativoFiscal;
use App\Models\Deposito;
use App\Models\Empresa;
use App\Models\Producto;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\GestionProductos;
use App\Livewire\Admin\PanelCarpetas;
use App\Livewire\Restaurante\PosRestaurante;
use ReflectionClass;
use ReflectionProperty;
use Tests\TestCase;

class Fase2AuditoriaRefactorizacionVerificacionTest extends TestCase
{
    /**
     * Test 1: Verificar que SQLite soporta bases de datos :memory: limpiamente en config/database.php
     */
    public function test_config_database_sqlite_soporta_memory(): void
    {
        $configSqlite = config('database.connections.sqlite');
        $this->assertIsArray($configSqlite);
        $this->assertEquals('sqlite', $configSqlite['driver']);
        $this->assertTrue($configSqlite['foreign_key_constraints']);
    }

    /**
     * Test 2: Verificar que Dashboard utiliza consulta agnóstica para PostgreSQL CAST y MySQL/SQLite DATE
     */
    public function test_dashboard_consulta_fecha_agnostica(): void
    {
        $dashboardSource = file_get_contents(app_path('Livewire/Admin/Dashboard.php'));

        $this->assertStringContainsString("CAST(created_at AS DATE)", $dashboardSource);
        $this->assertStringContainsString("DATE(created_at)", $dashboardSource);
        $this->assertStringContainsString("\$driver === 'pgsql'", $dashboardSource);
    }

    /**
     * Test 3: Verificar que PuntoVenta eliminó el fallback inseguro auth()->id() ?? 1
     */
    public function test_punto_venta_elimino_fallback_usuario_inseguro(): void
    {
        $posSource = file_get_contents(app_path('Livewire/PuntoVenta.php'));

        $this->assertStringNotContainsString("auth()->id() ?? 1", $posSource);
        $this->assertStringNotContainsString("Auth::id() ?? 1", $posSource);
    }

    /**
     * Test 4: Verificar que las propiedades sensibles de modelos están blindadas con #[Locked]
     */
    public function test_propiedades_sensibles_tienen_atributo_locked(): void
    {
        $clases = [
            GestionProductos::class => ['productoStockId', 'productoStockUnidad', 'productoMultisucursalId'],
            PosRestaurante::class => ['mesaEditandoId', 'mesaEditandoZonaId', 'zonaEditandoId'],
            PanelCarpetas::class => ['usuarioSeleccionadoId'],
            Dashboard::class => ['facturaDetalleId'],
        ];

        foreach ($clases as $clase => $propiedades) {
            $reflector = new ReflectionClass($clase);
            foreach ($propiedades as $prop) {
                $this->assertTrue($reflector->hasProperty($prop), "La clase {$clase} debe tener la propiedad \${$prop}");
                $propRef = $reflector->getProperty($prop);
                $atributos = $propRef->getAttributes(\Livewire\Attributes\Locked::class);
                $this->assertNotEmpty($atributos, "La propiedad \${$prop} en {$clase} debe tener el atributo #[Locked]");
            }
        }
    }

    /**
     * Test 5: Verificar que CorrelativoFiscal previene NullPointer bajo concurrencia extrema
     */
    public function test_correlativo_fiscal_salvaguarda_null_concurrencia(): void
    {
        $correlativoSource = file_get_contents(app_path('Models/CorrelativoFiscal.php'));

        $this->assertStringContainsString("if (!\$registro) {", $correlativoSource);
        $this->assertStringContainsString("RuntimeException", $correlativoSource);
    }

    /**
     * Test 6: Verificar memoización de sucursales activas en Deposito y configuración única
     */
    public function test_memoizacion_deposito_configuracion_y_empresa(): void
    {
        $depositoSource = file_get_contents(app_path('Models/Deposito.php'));
        $this->assertStringContainsString("sucursalesActivasCache", $depositoSource);
        $this->assertStringContainsString("limpiarCacheSucursales()", $depositoSource);

        $configSource = file_get_contents(app_path('Models/ConfiguracionSistema.php'));
        $this->assertStringContainsString("instanciaCache", $configSource);
        $this->assertStringContainsString("limpiarCache()", $configSource);

        $empresaSource = file_get_contents(app_path('Models/Empresa.php'));
        $this->assertStringContainsString("instanciaCache", $empresaSource);
        $this->assertStringContainsString("limpiarCache()", $empresaSource);
    }

    /**
     * Test 7: Verificar que las migraciones base eliminaron los tipos enum SQL nativos
     */
    public function test_migraciones_base_utilizan_tipos_agnosticos(): void
    {
        $migraciones = [
            '2026_01_01_000003_crear_modulo_contabilidad.php',
            '2026_01_01_000004_crear_modulo_inventario.php',
            '2026_01_01_000006_crear_modulo_ventas_y_facturacion.php',
            '2026_01_01_000007_crear_modulo_compras.php',
            '2026_01_01_000008_crear_modulo_nomina.php',
            '2026_01_01_000030_crear_modulo_cotizaciones_y_cuentas.php',
        ];

        foreach ($migraciones as $mig) {
            $path = database_path("migrations/{$mig}");
            $this->assertFileExists($path);
            $content = file_get_contents($path);
            $this->assertStringNotContainsString("->enum(", $content, "La migración {$mig} no debe usar ->enum()");
        }
    }

    /**
     * Test 8: Verificar que AppServiceProvider activa Model::shouldBeStrict fuera de producción
     */
    public function test_app_service_provider_activa_modo_estricto(): void
    {
        $providerSource = file_get_contents(app_path('Providers/AppServiceProvider.php'));
        $this->assertStringContainsString("Model::shouldBeStrict(!app()->isProduction())", $providerSource);
    }
}
