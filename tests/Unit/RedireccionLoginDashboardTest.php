<?php

namespace Tests\Unit;

use App\Livewire\Admin\Dashboard;
use App\Livewire\Auth\Login;
use Tests\TestCase;

class RedireccionLoginDashboardTest extends TestCase
{
    /**
     * TEST 1: El archivo Login.php redirige a admin.dashboard a todos los usuarios salvo al Super Administrador.
     */
    public function test_login_redirige_a_dashboard_para_usuarios_ordinarios(): void
    {
        $archivoLogin = file_get_contents(app_path('Livewire/Auth/Login.php'));

        // En mount()
        $this->assertStringContainsString("Auth::user()->esSuperAdmin()", $archivoLogin);
        $this->assertStringContainsString("redirectRoute('admin.dashboard', navigate: true)", $archivoLogin);
        $this->assertStringContainsString("redirectRoute('admin.carpetas', navigate: true)", $archivoLogin);

        // En iniciarSesion()
        $this->assertStringContainsString("redirectIntended(route('admin.dashboard'), navigate: true)", $archivoLogin);
        $this->assertStringContainsString("redirectIntended(route('admin.carpetas'), navigate: true)", $archivoLogin);

        // Ya no debe forzar a POS como destino predeterminado en Login
        $this->assertStringNotContainsString("redirectIntended(route('pos')", $archivoLogin);
    }

    /**
     * TEST 2: La ruta raíz '/' en web.php envía a admin.dashboard a los usuarios autenticados ordinarios.
     */
    public function test_ruta_home_redirige_a_dashboard(): void
    {
        $archivoRutas = file_get_contents(base_path('routes/web.php'));

        $this->assertStringContainsString("return redirect()->route('admin.dashboard');", $archivoRutas);
        $this->assertStringContainsString("if (\$user->esSuperAdmin()) {", $archivoRutas);
        $this->assertStringContainsString("return redirect()->route('admin.carpetas');", $archivoRutas);
    }

    /**
     * TEST 3: Dashboard.php permite el acceso a cualquier usuario autenticado sin rebotar a POS.
     */
    public function test_dashboard_permite_acceso_a_usuarios_autenticados(): void
    {
        $archivoDashboard = file_get_contents(app_path('Livewire/Admin/Dashboard.php'));

        // No debe rebotar a pos por falta de rol Administrador o permiso ventas.revisar
        $this->assertStringNotContainsString('tieneRol(\'Administrador\')', $archivoDashboard);
        $this->assertStringContainsString('if (!Auth::check()) {', $archivoDashboard);
        $this->assertStringContainsString("redirectRoute('login', navigate: true)", $archivoDashboard);
    }

    /**
     * TEST 4: La barra lateral incluye el Tablero / Dashboard como permitido para todos los usuarios.
     */
    public function test_barra_lateral_permite_dashboard_a_todos(): void
    {
        $archivoBarra = file_get_contents(resource_path('views/components/barra-lateral.blade.php'));

        $this->assertStringContainsString("'clave' => 'dashboard',\n            'permitido' => true,", $archivoBarra);
    }
}
