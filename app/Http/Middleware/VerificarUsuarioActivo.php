<?php

namespace App\Http\Middleware;

use App\Models\Usuario;
use Closure;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Expulsa y cierra sesión automáticamente en cualquier ruta protegida por `auth`
 * si la cuenta del usuario autenticado fue suspendida (`activo = false`).
 */
class VerificarUsuarioActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Usuario|null $usuario */
        $usuario = $request->user();

        if ($usuario !== null && ! $usuario->activo) {
            $ruta = $request->route();
            $nombreRuta = $ruta?->getName();

            if ($nombreRuta !== 'logout') {
                Auth::logout();
                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                $middlewares = $ruta ? $ruta->gatherMiddleware() : [];
                $tieneAuthMiddleware = in_array('auth', $middlewares, true)
                    || in_array(Authenticate::class, $middlewares, true)
                    || collect($middlewares)->contains(static fn ($mw): bool => is_string($mw) && str_starts_with($mw, 'auth:'));

                $esRutaProtegida = $tieneAuthMiddleware
                    || $request->is('admin', 'admin/*', 'mi-cuenta', 'mi-cuenta/*', 'aula', 'aula/*');

                if ($esRutaProtegida) {
                    abort(403, 'Tu cuenta se encuentra suspendida o inactiva.');
                }
            }
        }

        return $next($request);
    }
}
