<?php

namespace App\Http\Middleware;

use App\Models\Usuario;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware ligero RBAC a nivel de ruta (defensa en profundidad).
 *
 * - Respeta esSuperAdmin() como acceso total para cuentas activas.
 * - Bloquea inmediatamente cuentas suspendidas (activo = false).
 * - Admite múltiples permisos separados por '|' (p. ej. 'permiso:explorador.ver|explorador.gestionar').
 * - Soporta prefijo 'rol:NombreRol' para mantener paridad exacta con las reglas de rol de cada módulo.
 */
class VerificarPermisoRuta
{
    public function handle(Request $request, Closure $next, string ...$permisos): Response
    {
        /** @var Usuario|null $usuario */
        $usuario = $request->user();

        if (! $usuario) {
            abort(403, 'Acceso denegado: Se requiere una sesión autenticada.');
        }

        if (! $usuario->activo) {
            abort(403, 'Acceso denegado: Su cuenta se encuentra suspendida o inactiva.');
        }

        // 1. El Super Administrador posee acceso total sin restricciones
        if ($usuario->esSuperAdmin()) {
            return $next($request);
        }

        // 2. Descomponer los criterios recibidos (permiso1|permiso2 o múltiples argumentos)
        $criterios = [];
        foreach ($permisos as $bloque) {
            foreach (explode('|', $bloque) as $item) {
                $limpio = trim($item);
                if ($limpio !== '') {
                    $criterios[] = $limpio;
                }
            }
        }

        if (empty($criterios)) {
            abort(403, 'Configuración de permisos de ruta inválida.');
        }

        // 3. Evaluar criterios con el mismo motor RBAC del modelo Usuario
        foreach ($criterios as $criterio) {
            if (str_starts_with($criterio, 'rol:')) {
                $nombreRol = trim(substr($criterio, 4));
                if ($nombreRol !== '' && $usuario->tieneRol($nombreRol)) {
                    return $next($request);
                }
            } elseif ($usuario->tienePermiso($criterio)) {
                return $next($request);
            }
        }

        abort(403, 'Acceso denegado: No posee los permisos requeridos para acceder a este módulo.');
    }
}
