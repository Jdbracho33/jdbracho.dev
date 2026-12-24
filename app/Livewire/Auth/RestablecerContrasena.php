<?php

namespace App\Livewire\Auth;

use App\Models\Usuario;
use App\Services\ServicioAuditoria;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.publico', ['titulo' => 'Restablecer contraseña'])]
class RestablecerContrasena extends Component
{
    #[Locked]
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        if (Auth::check()) {
            $this->redirectRoute('cuenta.perfil', navigate: false);

            return;
        }

        $this->token = $token;
        $this->email = Str::lower(trim((string) request()->query('email', '')));
    }

    public function restablecer(): void
    {
        $claveThrottle = 'restablecer-contrasena:'.request()->ip();
        if (RateLimiter::tooManyAttempts($claveThrottle, 8)) {
            $segundos = RateLimiter::availableIn($claveThrottle);
            throw ValidationException::withMessages([
                'email' => "Demasiados intentos. Espera {$segundos} segundos.",
            ]);
        }
        RateLimiter::hit($claveThrottle, 120);

        $this->email = Str::lower(trim($this->email));

        $this->validate([
            'email' => ['required', 'string', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ], [
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
        ]);

        // No permitir restablecimiento en cuentas suspendidas sin revelar estado
        $candidato = Usuario::query()->where('email', $this->email)->first();
        if ($candidato && ! $candidato->activo) {
            $this->addError('email', 'El enlace de restablecimiento es inválido o ha expirado. Solicita uno nuevo.');

            return;
        }

        $estado = Password::broker()->reset(
            [
                'token' => $this->token,
                'email' => $this->email,
                'password' => $this->password,
                'password_confirmation' => $this->password_confirmation,
            ],
            function (Usuario $usuario, string $password): void {
                $usuario->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                $usuario->invalidarSesiones();

                ServicioAuditoria::registrar(
                    'usuario.password_restablecida',
                    "Restableció su contraseña mediante enlace seguro ({$usuario->email}).",
                    Usuario::class,
                    $usuario->id,
                    null,
                    $usuario
                );
            }
        );

        if ($estado !== Password::PASSWORD_RESET) {
            $this->addError('email', 'El enlace de restablecimiento es inválido o ha expirado. Solicita uno nuevo.');

            return;
        }

        session()->flash('estado', 'Contraseña restablecida correctamente. Ya puedes iniciar sesión.');
        $this->redirectRoute('login', navigate: false);
    }

    public function render()
    {
        return view('livewire.auth.restablecer-contrasena');
    }
}
