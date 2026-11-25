<?php

namespace App\Livewire\Auth;

use App\Models\BitacoraAuditoria;
use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Login extends Component
{
    #[Rule('required|email', message: 'Debe ingresar un correo electrónico válido.')]
    public string $email = '';

    #[Rule('required', message: 'Debe ingresar su contraseña.')]
    public string $password = '';

    public bool $recordarme = false;
    public string $perfilActivo = '';

    public function mount(): void
    {
        if (Auth::check()) {
            if (Auth::user()->esSuperAdmin()) {
                $this->redirectRoute('admin.carpetas', navigate: true);
            } else {
                $this->redirectRoute('admin.dashboard', navigate: true);
            }
        }
    }

    /**
     * Selección rápida de perfil para demostración y desarrollo (solo en entorno local)
     */
    public function seleccionarPerfil(string $tipo): void
    {
        if (!app()->environment('local')) {
            return;
        }

        $this->perfilActivo = $tipo;

        switch ($tipo) {
            case 'admin':
                $this->email = 'admin@admin.com';
                $this->password = 'admin123';
                break;
            case 'cajero':
                $this->email = 'cajero@empresa.com';
                $this->password = '12345678';
                break;
            case 'contador':
                $this->email = 'contador@empresa.com';
                $this->password = '12345678';
                break;
            case 'almacen':
                $this->email = 'almacen@empresa.com';
                $this->password = '12345678';
                break;
            case 'mesonero':
                $this->email = 'mesonero@empresa.com';
                $this->password = '12345678';
                break;
        }
    }

    public function iniciarSesion(): void
    {
        $this->validate();

        // Rate Limiting: 5 intentos por minuto por IP / Correo
        $throttleKey = Str::lower(trim($this->email)) . '|' . request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $segundos = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'email' => "Demasiados intentos de inicio de sesión. Por favor espere {$segundos} segundos antes de intentar nuevamente.",
            ]);
        }

        // Seguridad: El Super Administrador (Usuario0) tiene su acceso estrictamente
        // reservado a la URL secreta y está totalmente oculto en el login ordinario
        $posibleSuperAdmin = Usuario::where('email', $this->email)->first();
        if ($posibleSuperAdmin && $posibleSuperAdmin->esSuperAdmin()) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages([
                'email' => 'Las credenciales ingresadas no corresponden a este portal de acceso.',
            ]);
        }

        $credenciales = [
            'email' => $this->email,
            'password' => $this->password,
            'activo' => true,
        ];

        if (Auth::attempt($credenciales, $this->recordarme)) {
            RateLimiter::clear($throttleKey);
            session()->regenerate();

            // Registrar en Bitácora de Auditoría
            BitacoraAuditoria::create([
                'usuario_id' => Auth::id(),
                'modulo' => 'SEGURIDAD',
                'accion' => 'LOGIN',
                'tabla' => 'usuarios',
                'registro_id' => Auth::id(),
                'datos_nuevos' => ['evento' => 'Inicio de sesión exitoso'],
                'direccion_ip' => request()->ip(),
                'agente_usuario' => request()->userAgent(),
            ]);

            if (Auth::user()->esSuperAdmin()) {
                $this->redirectIntended(route('admin.carpetas'), navigate: true);
            } else {
                $this->redirectIntended(route('admin.dashboard'), navigate: true);
            }
            return;
        }

        RateLimiter::hit($throttleKey, 60);

        throw ValidationException::withMessages([
            'email' => 'Las credenciales ingresadas no coinciden o la cuenta está inactiva.',
        ]);
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
