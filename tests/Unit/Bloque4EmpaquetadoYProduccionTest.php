<?php

namespace Tests\Unit;

use App\Console\Commands\OptimizarProduccion;
use App\Console\Commands\VerificarIntegridadErp;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ModuloErpCompletoSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use ReflectionClass;
use Tests\TestCase;

class Bloque4EmpaquetadoYProduccionTest extends TestCase
{
    /**
     * Test 1: Verificar que los comandos artisan de producción existen y están registrados.
     */
    public function test_comandos_artisan_produccion_registrados(): void
    {
        $this->assertTrue(class_exists(VerificarIntegridadErp::class));
        $this->assertTrue(class_exists(OptimizarProduccion::class));

        $exitCode = Artisan::call('erp:optimizar');
        $this->assertSame(0, $exitCode);
    }

    /**
     * Test 2: Verificar la existencia de las vistas de error personalizadas del ERP (403, 404, 500).
     */
    public function test_vistas_de_error_personalizadas_existen(): void
    {
        $this->assertTrue(File::exists(resource_path('views/errors/403.blade.php')));
        $this->assertTrue(File::exists(resource_path('views/errors/404.blade.php')));
        $this->assertTrue(File::exists(resource_path('views/errors/500.blade.php')));

        $contenido403 = File::get(resource_path('views/errors/403.blade.php'));
        $this->assertStringContainsString('403 - Acceso Restringido', $contenido403);

        $contenido404 = File::get(resource_path('views/errors/404.blade.php'));
        $this->assertStringContainsString('404 - Recurso no Encontrado', $contenido404);

        $contenido500 = File::get(resource_path('views/errors/500.blade.php'));
        $this->assertStringContainsString('500 - Error de Servidor', $contenido500);
    }

    /**
     * Test 3: Verificar que el Seeder del Ciclo ERP Completo está registrado en DatabaseSeeder.
     */
    public function test_seeder_ciclo_erp_completo_registrado(): void
    {
        $this->assertTrue(class_exists(ModuloErpCompletoSeeder::class));

        $dbSeederFile = File::get(database_path('seeders/DatabaseSeeder.php'));
        $this->assertStringContainsString('ModuloErpCompletoSeeder::class', $dbSeederFile);
    }

    /**
     * Test 4: Preservación del acceso secreto /root0 y credenciales maestras.
     */
    public function test_acceso_secreto_y_credenciales_maestras_preservadas(): void
    {
        $this->assertTrue(Route::has('superadmin.root0') || Route::has('superadmin.secreto') || Route::has('admin.super_root'));

        $usuarioSeederFile = File::get(database_path('seeders/UsuarioSeeder.php'));
        $this->assertStringContainsString('Usuario0@usuario0.com', $usuarioSeederFile);
        $this->assertStringContainsString('Usuario0', $usuarioSeederFile);
    }

    /**
     * Test 5: Documentación técnica actualizada en z-leer.txt.
     */
    public function test_documentacion_tecnica_actualizada(): void
    {
        $zleerPath = base_path('z-leer.txt');
        $this->assertTrue(File::exists($zleerPath));

        $contenido = File::get($zleerPath);
        $this->assertStringContainsString('EXPANSIÓN EMPRESARIAL FULL-STACK: BLOQUE 3 Y BLOQUE 4', $contenido);
        $this->assertStringContainsString('MÓDULO DE COMPRAS Y CUENTAS POR PAGAR (CxP)', $contenido);
        $this->assertStringContainsString('MÓDULO DE COBRANZAS Y CUENTAS POR COBRAR (CxC) CON DIFERENCIAL CAMBIARIO', $contenido);
        $this->assertStringContainsString('PRESUPUESTOS Y COTIZACIONES CONVERTIBLES A VENTA (POS)', $contenido);
    }
}
