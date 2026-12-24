<?php

namespace App\Livewire\Cuenta;

use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.publico', ['titulo' => 'Mi Cuenta'])]
class PerfilUsuario extends Component
{
    public string $nombre = '';

    #[Locked]
    public string $email = '';

    public string $telefono = '';

    public string $titulo_profesional = '';

    public string $biografia = '';

    public string $password_actual = '';

    public string $password_nueva = '';

    public string $password_nueva_confirmation = '';

    public function mount(): void
    {
        $usuario = $this->usuarioActivo();
        $this->nombre = $usuario->nombre;
        $this->email = $usuario->email;
        $this->telefono = (string) ($usuario->telefono ?? '');
        $this->titulo_profesional = (string) ($usuario->titulo_profesional ?? '');
        $this->biografia = (string) ($usuario->biografia ?? '');
    }

    public function guardarPerfil(): void
    {
        $usuario = $this->usuarioActivo();

        $datos = $this->validate([
            'nombre' => ['required', 'string', 'min:3', 'max:120'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'titulo_profesional' => ['nullable', 'string', 'max:120'],
            'biografia' => ['nullable', 'string', 'max:1000'],
        ]);

        $usuario->update([
            'nombre' => trim($datos['nombre']),
            'telefono' => trim((string) ($datos['telefono'] ?? '')) !== '' ? trim((string) $datos['telefono']) : null,
            'titulo_profesional' => trim((string) ($datos['titulo_profesional'] ?? '')) !== '' ? trim((string) $datos['titulo_profesional']) : null,
            'biografia' => trim((string) ($datos['biografia'] ?? '')) !== '' ? trim((string) $datos['biografia']) : null,
        ]);

        $this->dispatch('alerta', mensaje: 'Perfil actualizado correctamente.', tipo: 'success');
    }

    public function actualizarContrasena(): void
    {
        $usuario = $this->usuarioActivo();

        $claveThrottle = 'perfil-password:'.$usuario->id;
        if (RateLimiter::tooManyAttempts($claveThrottle, 5)) {
            $segundos = RateLimiter::availableIn($claveThrottle);
            $this->addError('password_actual', "Demasiados intentos. Espera {$segundos} segundos antes de volver a intentar.");

            return;
        }

        $this->validate([
            'password_actual' => ['required', 'string', 'max:128'],
            'password_nueva' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ], [
            'password_nueva.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'password_nueva.max' => 'La nueva contraseña no puede superar los 128 caracteres.',
            'password_nueva.confirmed' => 'La confirmación de la nueva contraseña no coincide.',
        ]);

        if (! Hash::check($this->password_actual, $usuario->password)) {
            RateLimiter::hit($claveThrottle, 300);
            $this->addError('password_actual', 'La contraseña actual no es correcta.');

            return;
        }

        RateLimiter::clear($claveThrottle);

        $usuario->forceFill([
            'password' => Hash::make($this->password_nueva),
            'remember_token' => Str::random(60),
        ])->save();

        session()->regenerate();
        $usuario->invalidarSesiones(session()->getId());
        $this->resetValidation();
        $this->reset(['password_actual', 'password_nueva', 'password_nueva_confirmation']);
        $this->dispatch('alerta', mensaje: 'Contraseña actualizada de forma segura.', tipo: 'success');
    }

    public function reenviarVerificacionCorreo(): void
    {
        $usuario = $this->usuarioActivo();

        if ($usuario->tieneEmailVerificado()) {
            $this->dispatch('alerta', mensaje: 'Tu correo electrónico ya se encuentra verificado.', tipo: 'info');

            return;
        }

        $claveThrottle = 'reenviar-verificacion:'.$usuario->id;
        if (RateLimiter::tooManyAttempts($claveThrottle, 3)) {
            $segundos = RateLimiter::availableIn($claveThrottle);
            $this->dispatch('alerta', mensaje: "Espera {$segundos} segundos antes de solicitar otro enlace.", tipo: 'warning');

            return;
        }
        RateLimiter::hit($claveThrottle, 300);

        $usuario->enviarCorreoVerificacion();
        $this->dispatch('alerta', mensaje: 'Hemos enviado un nuevo enlace de verificación a tu correo electrónico.', tipo: 'success');
    }

    private function usuarioActivo(): Usuario
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->activo) {
            abort(403, 'Tu cuenta se encuentra suspendida o inactiva.');
        }

        return $usuario;
    }

    public function render()
    {
        $usuario = $this->usuarioActivo();
        $usuario->loadMissing('roles');

        return view('livewire.cuenta.perfil-usuario', [
            'usuario' => $usuario,
        ]);
    }
}
