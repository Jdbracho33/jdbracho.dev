<?php

namespace App\Livewire\Auth;

use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.publico', ['titulo' => 'Recuperar contraseña'])]
class OlvideContrasena extends Component
{
    public string $email = '';

    #[Locked]
    public bool $enviado = false;

    public function mount(): void
    {
        if (Auth::check()) {
            $this->redirectRoute('cuenta.perfil', navigate: false);
        }
    }

    public function enviarEnlace(): void
    {
        $claveThrottle = 'olvide-contrasena:'.request()->ip();
        if (RateLimiter::tooManyAttempts($claveThrottle, 5)) {
            $segundos = RateLimiter::availableIn($claveThrottle);
            throw ValidationException::withMessages([
                'email' => "Demasiadas solicitudes de recuperación. Espera {$segundos} segundos.",
            ]);
        }
        RateLimiter::hit($claveThrottle, 120);

        $this->email = Str::lower(trim($this->email));

        $this->validate([
            'email' => ['required', 'string', 'email', 'max:150'],
        ], [
            'email.required' => 'Ingresa tu correo electrónico registrado.',
            'email.email' => 'Ingresa un correo electrónico válido.',
        ]);

        // Evitar enviar enlaces a cuentas suspendidas sin revelar existencia del correo
        $usuario = Usuario::query()->where('email', $this->email)->first();
        if ($usuario && $usuario->activo) {
            try {
                $estado = Password::broker()->sendResetLink(['email' => $this->email]);
                if (! in_array($estado, [Password::RESET_LINK_SENT, Password::RESET_THROTTLED], true)) {
                    Log::warning('No se pudo despachar el enlace de recuperación de contraseña.', [
                        'usuario_id' => $usuario->id,
                        'estado' => $estado,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::error('Excepción al despachar enlace de recuperación de contraseña.', [
                    'usuario_id' => $usuario->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->enviado = true;
    }

    public function render()
    {
        return view('livewire.auth.olvide-contrasena');
    }
}
