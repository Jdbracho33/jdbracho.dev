<?php

namespace App\Livewire\Auth;

use App\Models\ConfiguracionSitio;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.publico', ['titulo' => 'Crear cuenta'])]
class Registro extends Component
{
    public string $nombre = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        if (Auth::check()) {
            $this->redirectRoute('cuenta.perfil', navigate: false);
        }
    }

    public function registrar(): void
    {
        $config = ConfiguracionSitio::obtener();
        if (! $config->registro_publico_habilitado) {
            throw ValidationException::withMessages([
                'email' => 'El registro público se encuentra deshabilitado temporalmente.',
            ]);
        }

        $claveThrottle = 'registro:'.request()->ip();
        if (RateLimiter::tooManyAttempts($claveThrottle, 5)) {
            $segundos = RateLimiter::availableIn($claveThrottle);
            throw ValidationException::withMessages([
                'email' => "Demasiados intentos de registro. Espera {$segundos} segundos.",
            ]);
        }

        // Registrar intento antes de validar unique para impedir enumeración masiva de correos
        RateLimiter::hit($claveThrottle, 120);

        $this->email = Str::lower(trim($this->email));

        $datos = $this->validate([
            'nombre' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:usuarios,email'],
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ], [
            'nombre.required' => 'El nombre completo es obligatorio.',
            'email.unique' => 'Ya existe una cuenta registrada con ese correo electrónico.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.max' => 'La contraseña no puede superar los 128 caracteres.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
        ]);

        try {
            $usuario = DB::transaction(function () use ($datos): Usuario {
                $nuevo = Usuario::create([
                    'nombre' => trim($datos['nombre']),
                    'email' => Str::lower(trim($datos['email'])),
                    'password' => Hash::make($datos['password']),
                    'activo' => true,
                ]);

                $rolEstudiante = Rol::where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->first();
                if ($rolEstudiante) {
                    $nuevo->roles()->syncWithoutDetaching([$rolEstudiante->id]);
                }

                return $nuevo;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => 'Ya existe una cuenta registrada con ese correo electrónico.',
            ]);
        }

        Auth::login($usuario);
        session()->regenerate();

        try {
            $usuario->enviarCorreoVerificacion();
        } catch (\Throwable $e) {
            report($e);
        }

        $this->redirectRoute('cuenta.perfil', navigate: false);
    }

    public function render()
    {
        return view('livewire.auth.registro', [
            'registroHabilitado' => ConfiguracionSitio::obtener()->registro_publico_habilitado,
        ]);
    }
}
