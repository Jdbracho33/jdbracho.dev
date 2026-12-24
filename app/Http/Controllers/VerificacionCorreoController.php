<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Services\ServicioAuditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VerificacionCorreoController extends Controller
{
    public function verificar(Request $request, int $id, string $hash): RedirectResponse
    {
        $usuario = Usuario::query()->findOrFail($id);

        if (! $usuario->activo) {
            abort(403, 'Tu cuenta se encuentra suspendida o inactiva.');
        }

        if (! hash_equals(sha1($usuario->email), $hash)) {
            abort(403, 'El enlace de verificación de correo no es válido.');
        }

        $actualizado = Usuario::query()
            ->whereKey($usuario->id)
            ->whereNull('email_verificado_en')
            ->update(['email_verificado_en' => now()]);

        if ($actualizado === 1) {
            ServicioAuditoria::registrar(
                'usuario.correo_verificado',
                "Verificó el correo electrónico {$usuario->email}.",
                Usuario::class,
                $usuario->id,
                null,
                $usuario
            );
        }

        if (Auth::check()) {
            $destino = (int) Auth::id() === (int) $usuario->id ? 'cuenta.perfil' : 'inicio';
        } else {
            $destino = 'login';
        }

        return redirect()
            ->route($destino)
            ->with('estado', 'Tu correo electrónico ha sido verificado correctamente.');
    }
}
