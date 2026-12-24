<?php

namespace App\Livewire\Auth;

use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('components.layouts.publico', ['titulo' => 'Iniciar sesión'])]
class Login extends Component
{
    #[Validate('required|email', message: 'Ingresa un correo electrónico válido.')]
    public string $email = '';

    #[Validate('required|string|max:128', message: 'Ingresa tu contraseña.')]
    public string $password = '';

    public bool $recordarme = false;

    public function mount(): void
    {
        if (Auth::check()) {
            $this->redirigirSegunRol(Auth::user());
        }
    }

    public function iniciarSesion(): void
    {
        $this->validate();

        $emailBuscado = Str::lower(trim($this->email));
        $ip = (string) request()->ip();
        $claveThrottle = 'login:'.$emailBuscado.'|'.$ip;
        $claveThrottleIp = 'login:ip:'.$ip;
        $claveThrottleEmail = 'login:email:'.$emailBuscado;

        if (RateLimiter::tooManyAttempts($claveThrottle, 5)) {
            $segundos = RateLimiter::availableIn($claveThrottle);
            throw ValidationException::withMessages([
                'email' => "Demasiados intentos fallidos. Intenta nuevamente en {$segundos} segundos.",
            ]);
        }

        if (RateLimiter::tooManyAttempts($claveThrottleIp, 25)) {
            $segundos = RateLimiter::availableIn($claveThrottleIp);
            throw ValidationException::withMessages([
                'email' => "Demasiados intentos desde esta red. Intenta nuevamente en {$segundos} segundos.",
            ]);
        }

        if (RateLimiter::tooManyAttempts($claveThrottleEmail, 15)) {
            $segundos = RateLimiter::availableIn($claveThrottleEmail);
            throw ValidationException::withMessages([
                'email' => "Demasiados intentos para esta cuenta. Intenta nuevamente en {$segundos} segundos.",
            ]);
        }

        $usuario = Usuario::query()
            ->where('email', $emailBuscado)
            ->where('activo', true)
            ->first();

        // Mitigar enumeración por tiempo ejecutando verificación dummy con el mismo costo bcrypt (12)
        $hashObjetivo = $usuario?->password ?? '$2y$12$yrF5b9ntCU7vMZestOLTsed2qtQng0VMeFMuGyB/fAVHflFLFisKu';
        $credencialValida = Hash::check($this->password, $hashObjetivo);

        if (! $usuario || ! $credencialValida) {
            RateLimiter::hit($claveThrottle, 60);
            RateLimiter::hit($claveThrottleIp, 300);
            RateLimiter::hit($claveThrottleEmail, 900);

            throw ValidationException::withMessages([
                'email' => 'Las credenciales no coinciden o tu cuenta se encuentra inactiva.',
            ]);
        }

        Auth::login($usuario, $this->recordarme);
        RateLimiter::clear($claveThrottle);
        RateLimiter::clear($claveThrottleEmail);
        session()->regenerate();

        $usuario->loadMissing('roles');

        $this->redirigirSegunRol($usuario);
    }

    private function redirigirSegunRol(?Usuario $usuario): void
    {
        if ($usuario && $usuario->puedeAccederAdmin()) {
            $this->redirectIntended(route('admin.dashboard'), navigate: false);

            return;
        }

        $this->redirectIntended(route('cuenta.perfil'), navigate: false);
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
