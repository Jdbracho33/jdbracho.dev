<?php

namespace Tests\Unit;

use App\Http\Middleware\VerificarSistemaActivo;
use App\Livewire\Admin\GestionFacturas;
use App\Livewire\Admin\GestionMonedas;
use App\Livewire\Admin\LibrosFiscales;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\LoginSecretoSuperAdmin;
use App\Models\ConfiguracionSistema;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class Bloque1CorreccionesCriticasTest extends TestCase
{
    /**
     * TEST 1: Verificar que GestionMonedas no hace referencia al modelo inexistente PagoCompra
     * y utiliza Schema::hasTable('pagos_compra') y DB::table de forma segura.
     */
    public function test_eliminar_metodo_pago_seguro_sin_referencia_inexistente(): void
    {
        $archivo = file_get_contents(app_path('Livewire/Admin/GestionMonedas.php'));

        $this->assertStringNotContainsString('use App\Models\PagoCompra;', $archivo, 'No debe importar PagoCompra');
        $this->assertStringNotContainsString('PagoCompra::where', $archivo, 'No debe invocar directamente PagoCompra::where');
        $this->assertStringContainsString("Schema::hasTable('pagos_compra')", $archivo, 'Debe verificar existencia de tabla con Schema::hasTable');
        $this->assertStringContainsString("DB::table('pagos_compra')", $archivo, 'Debe consultar con DB::table');

        $refClass = new ReflectionClass(GestionMonedas::class);
        $this->assertTrue($refClass->hasMethod('eliminarMetodoPago'));
        $method = $refClass->getMethod('eliminarMetodoPago');
        $this->assertEquals(1, $method->getNumberOfParameters());
    }

    /**
     * TEST 2: Blindaje de LibrosFiscales en mount(): Solo Super Administrador,
     * Administrador, Contador o permisos contabilidad.revisar / ventas.revisar pueden acceder.
     */
    public function test_blindaje_acceso_libros_fiscales(): void
    {
        $archivo = file_get_contents(app_path('Livewire/Admin/LibrosFiscales.php'));

        $this->assertStringContainsString("redirectRoute('pos', navigate: true)", $archivo, 'Debe redirigir a POS si no cumple los requisitos');
        $this->assertStringContainsString('esSuperAdmin', $archivo, 'Debe validar esSuperAdmin');
        $this->assertStringContainsString('Administrador', $archivo, 'Debe validar rol Administrador');
        $this->assertStringContainsString('Contador', $archivo, 'Debe validar rol Contador');
        $this->assertStringContainsString('contabilidad.revisar', $archivo, 'Debe validar permiso contabilidad.revisar');
        $this->assertStringContainsString('ventas.revisar', $archivo, 'Debe validar permiso ventas.revisar');

        $refClass = new ReflectionClass(LibrosFiscales::class);
        $this->assertTrue($refClass->hasProperty('pestanaActiva'));
        $this->assertTrue($refClass->hasProperty('anioSeleccionado'));
        $this->assertTrue($refClass->hasProperty('mesSeleccionado'));
    }

    /**
     * TEST 3: Protección de la ruta POST /admin/ajustar-almacenamiento.
     * Solo usuarios con rol Super Administrador pueden ejecutarla.
     */
    public function test_proteger_ruta_ajuste_almacenamiento(): void
    {
        $archivoRutas = file_get_contents(base_path('routes/web.php'));

        $this->assertStringContainsString('/admin/ajustar-almacenamiento', $archivoRutas);
        $this->assertStringContainsString('esSuperAdmin', $archivoRutas);
        $this->assertStringContainsString('abort(403', $archivoRutas);
    }

    /**
     * TEST 4: Middleware VerificarSistemaActivo bloquea cuando el sistema está inactivo
     * o la licencia vencida, y bloquea Livewire general pero permite rutas autorizadas y Super Admin.
     */
    public function test_verificar_sistema_activo_expiracion_y_livewire(): void
    {
        $archivoMiddleware = file_get_contents(app_path('Http/Middleware/VerificarSistemaActivo.php'));

        $this->assertStringContainsString('ConfiguracionSistema::estaActivo()', $archivoMiddleware, 'Debe usar ConfiguracionSistema::estaActivo()');
        $this->assertStringNotContainsString("\$request->is('livewire/*')\n            ) {\n            return \$next(\$request);", $archivoMiddleware);
        $this->assertStringContainsString('esPeticionLivewirePermitida', $archivoMiddleware);

        // Probar el método privado esPeticionLivewirePermitida mediante Reflection
        $middleware = new VerificarSistemaActivo();
        $refMethod = new ReflectionMethod($middleware, 'esPeticionLivewirePermitida');

        // Petición referenciada desde POS (debe ser bloqueada)
        $reqPos = Request::create('/livewire/update', 'POST');
        $reqPos->headers->set('referer', 'http://localhost/pos');
        $permitidaPos = $refMethod->invoke($middleware, $reqPos, 'root0');
        $this->assertFalse($permitidaPos, 'Livewire desde /pos no debe permitirse con sistema inactivo');

        // Petición referenciada desde Login (debe ser permitida)
        $reqLogin = Request::create('/livewire/update', 'POST');
        $reqLogin->headers->set('referer', 'http://localhost/login');
        $permitidaLogin = $refMethod->invoke($middleware, $reqLogin, 'root0');
        $this->assertTrue($permitidaLogin, 'Livewire desde /login debe ser permitida');

        // Petición referenciada desde Super Admin Secreto (debe ser permitida)
        $reqRoot = Request::create('/livewire/update', 'POST');
        $reqRoot->headers->set('referer', 'http://localhost/root0');
        $permitidaRoot = $refMethod->invoke($middleware, $reqRoot, 'root0');
        $this->assertTrue($permitidaRoot, 'Livewire desde /root0 debe ser permitida');
    }

    /**
     * TEST 5: Login y LoginSecretoSuperAdmin limpian credenciales y aplican Rate Limiting.
     */
    public function test_credenciales_vacias_y_rate_limiting_login(): void
    {
        $login = new Login();
        $this->assertSame('', $login->email, 'El correo de Login debe inicializarse vacío');
        $this->assertSame('', $login->password, 'La contraseña de Login debe inicializarse vacía');

        $archivoLogin = file_get_contents(app_path('Livewire/Auth/Login.php'));
        $this->assertStringContainsString('RateLimiter::tooManyAttempts', $archivoLogin);
        $this->assertStringContainsString('RateLimiter::hit', $archivoLogin);
        $this->assertStringContainsString('RateLimiter::clear', $archivoLogin);
        $this->assertStringContainsString("app()->environment('local')", $archivoLogin);

        $archivoLoginSecreto = file_get_contents(app_path('Livewire/Auth/LoginSecretoSuperAdmin.php'));
        $this->assertStringContainsString('RateLimiter::tooManyAttempts', $archivoLoginSecreto);
        $this->assertStringContainsString('RateLimiter::hit', $archivoLoginSecreto);
        $this->assertStringContainsString('RateLimiter::clear', $archivoLoginSecreto);

        // Verificar funcionamiento del RateLimiter con llave única
        $throttleKey = 'test_unit_rate_limit|127.0.0.1';
        RateLimiter::clear($throttleKey);

        for ($i = 0; $i < 5; $i++) {
            RateLimiter::hit($throttleKey, 60);
        }

        $this->assertTrue(RateLimiter::tooManyAttempts($throttleKey, 5));
        $this->assertGreaterThan(0, RateLimiter::availableIn($throttleKey));

        RateLimiter::clear($throttleKey);
        $this->assertFalse(RateLimiter::tooManyAttempts($throttleKey, 5));
    }

    /**
     * TEST 6: Habilitación de anulación de factura y emisión de Nota de Crédito en UI (Backend + Frontend).
     */
    public function test_gestion_facturas_anulacion_y_permisos(): void
    {
        $refClass = new ReflectionClass(GestionFacturas::class);

        // Propiedades de anulación
        $this->assertTrue($refClass->hasProperty('mostrarModalAnulacion'));
        $this->assertTrue($refClass->hasProperty('facturaParaAnularId'));
        $this->assertTrue($refClass->hasProperty('facturaParaAnularNumero'));
        $this->assertTrue($refClass->hasProperty('motivoAnulacion'));
        $this->assertTrue($refClass->hasProperty('pinSupervisorAnulacion'));

        // Métodos de anulación
        $this->assertTrue($refClass->hasMethod('abrirModalAnularFactura'));
        $this->assertTrue($refClass->hasMethod('cerrarModalAnulacion'));
        $this->assertTrue($refClass->hasMethod('procesarAnulacionFactura'));

        $archivoClase = file_get_contents(app_path('Livewire/Admin/GestionFacturas.php'));
        $this->assertStringContainsString('anularFactura', $archivoClase);
        $this->assertStringContainsString('ventas.auditar', $archivoClase);
        $this->assertStringContainsString('ventas.modificar', $archivoClase);
        $this->assertStringContainsString('min:10', $archivoClase, 'Debe exigir al menos 10 caracteres para el motivo');

        // Vista Blade
        $archivoBlade = file_get_contents(resource_path('views/livewire/admin/gestion-facturas.blade.php'));
        $this->assertStringContainsString('abrirModalAnularFactura', $archivoBlade, 'Debe tener botón para abrir modal de anulación');
        $this->assertStringContainsString('mostrarModalAnulacion', $archivoBlade, 'Debe incluir el modal de anulación');
        $this->assertStringContainsString('procesarAnulacionFactura', $archivoBlade, 'El formulario debe invocar procesarAnulacionFactura');
        $this->assertStringContainsString('motivoAnulacion', $archivoBlade, 'Debe enlazar con wire:model motivoAnulacion');
        $this->assertStringContainsString('pinSupervisorAnulacion', $archivoBlade, 'Debe enlazar con wire:model pinSupervisorAnulacion');
    }
}
