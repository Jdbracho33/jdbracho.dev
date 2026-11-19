<?php

namespace App\Http\Middleware;

use App\Models\ConfiguracionSistema;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerificarSistemaActivo
{
    /**
     * Verificar si el sistema está habilitado operativamente o bloqueado por el Super Administrador / licencia vencida.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $config = ConfiguracionSistema::obtener();

        // 1. Si el sistema está activo operativamente y la licencia no está vencida, permitir acceso normal
        if (ConfiguracionSistema::estaActivo()) {
            return $next($request);
        }

        // 2. Si el usuario autenticado es el Super Administrador Maestro, permitir acceso total
        if (Auth::check() && Auth::user()?->esSuperAdmin()) {
            return $next($request);
        }

        // 3. Permitir rutas públicas del Super Administrador, login, logout y acceso secreto
        $codigoSecreto = $config->codigo_secreto_acceso ?: 'root0';
        if ($request->is($codigoSecreto) || 
            $request->is('root0') || 
            $request->is('sec/*') || 
            $request->is('login') ||
            $request->is('logout') || 
            $request->is('admin/super-root*')) {
            return $next($request);
        }

        // 4. Si es una petición de Livewire, solo permitirla si proviene exclusivamente
        // de login, superadmin.root0, superadmin.secreto o admin.super_root
        if ($request->is('livewire/*')) {
            if ($this->esPeticionLivewirePermitida($request, $codigoSecreto)) {
                return $next($request);
            }
        }

        // 5. Mostrar pantalla de bloqueo / suspensión del sistema (HTTP 503 Service Unavailable)
        return response()->view('sistema-bloqueado', [
            'config' => $config,
        ], 503);
    }

    /**
     * Comprobar si la petición de Livewire proviene exclusivamente de rutas autorizadas durante el bloqueo.
     */
    private function esPeticionLivewirePermitida(Request $request, string $codigoSecreto): bool
    {
        $rutasPermitidas = [
            'login',
            'root0',
            'admin/super-root',
        ];

        // A. Verificar Referer de la petición HTTP
        $referer = (string) $request->headers->get('referer', '');
        if (!empty($referer)) {
            $refererPath = trim((string) parse_url($referer, PHP_URL_PATH), '/');

            if (in_array($refererPath, $rutasPermitidas, true) ||
                str_starts_with($refererPath, 'sec/') ||
                str_starts_with($refererPath, 'admin/super-root') ||
                ($codigoSecreto !== '' && $refererPath === trim($codigoSecreto, '/'))
            ) {
                return true;
            }
        }

        // B. Verificar payload de componentes de Livewire (Livewire 3)
        $components = $request->input('components', []);
        if (is_array($components) && !empty($components)) {
            $nombresPermitidos = [
                'auth.login',
                'auth.login-secreto-super-admin',
                'admin.consola-super-admin',
                \App\Livewire\Auth\Login::class,
                \App\Livewire\Auth\LoginSecretoSuperAdmin::class,
                \App\Livewire\Admin\ConsolaSuperAdmin::class,
            ];

            $todosPermitidos = true;
            foreach ($components as $component) {
                $snapshot = $component['snapshot'] ?? null;
                $memo = [];
                if (is_string($snapshot)) {
                    $decoded = json_decode($snapshot, true);
                    $memo = is_array($decoded) ? ($decoded['memo'] ?? []) : [];
                } elseif (is_array($snapshot)) {
                    $memo = $snapshot['memo'] ?? [];
                }

                $componentName = $memo['name'] ?? '';
                $componentPath = trim((string) ($memo['path'] ?? ''), '/');

                $nombreValido = in_array($componentName, $nombresPermitidos, true);
                $pathValido = in_array($componentPath, $rutasPermitidas, true) ||
                              str_starts_with($componentPath, 'sec/') ||
                              str_starts_with($componentPath, 'admin/super-root') ||
                              ($codigoSecreto !== '' && $componentPath === trim($codigoSecreto, '/'));

                if (!$nombreValido && !$pathValido) {
                    $todosPermitidos = false;
                    break;
                }
            }

            if ($todosPermitidos) {
                return true;
            }
        }

        return false;
    }
}
