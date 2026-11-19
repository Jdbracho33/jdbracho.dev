<?php

namespace App\Livewire\Auth;

use App\Models\BitacoraAuditoria;
use App\Models\ConfiguracionSistema;
use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use Livewire\Component;

#[Layout('components.layouts.app')]
class LoginSecretoSuperAdmin extends Component
{
    #[Rule('required', message: 'Ingrese el identificador maestro de Usuario0.')]
    public string $usuario = 'Usuario0';

    #[Rule('required', message: 'Ingrese la contraseña de Usuario0.')]
    public string $password = '';

    public string $codigoIngresado = '';

    public function mount(string $codigo = ''): void
    {
        $this->codigoIngresado = $codigo;
        $config = ConfiguracionSistema::obtener();
        $codigoValido = $config->codigo_secreto_acceso ?: 'root0';

        // Validar que el código en la URL coincida con el secreto configurado
        if (!empty($codigo) && $codigo !== $codigoValido && $codigo !== 'root0') {
            $this->redirectRoute('login', navigate: true);
            return;
        }

        // Si ya está autenticado como Super Admin, ir a la consola
        if (Auth::check()) {
            if (Auth::user()->esSuperAdmin()) {
                $this->redirectRoute('admin.super_root', navigate: true);
                return;
            }
            Auth::logout();
            session()->invalidate();
        }
    }

    public function autenticarSuperAdmin()
    {
        $this->validate();

        // Rate Limiting: 5 intentos por minuto por IP / Identificador
        $throttleKey = 'superadmin|' . Str::lower(trim($this->usuario)) . '|' . request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $segundos = RateLimiter::availableIn($throttleKey);
            $this->addError('usuario', "Demasiados intentos de acceso maestro. Por favor espere {$segundos} segundos antes de intentar nuevamente.");
            return;
        }

        $loginInput = trim($this->usuario);

        // Buscar a Usuario0 por email o nombre de usuario
        $user = Usuario::where('email', $loginInput)
            ->orWhere('nombre', $loginInput)
            ->first();

        if (!$user && (strtolower($loginInput) === 'usuario0' || strtolower($loginInput) === 'usuario0@usuario0.com')) {
            $user = Usuario::where('email', 'Usuario0@usuario0.com')->first();
        }

        if (!$user || !Hash::check($this->password, $user->password) || !$user->esSuperAdmin()) {
            RateLimiter::hit($throttleKey, 60);
            $this->addError('usuario', 'Credenciales maestras inválidas o no autorizadas para Usuario0.');
            return;
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, remember: false);
        session()->regenerate();

        BitacoraAuditoria::create([
            'usuario_id' => $user->id,
            'modulo' => 'SEGURIDAD',
            'accion' => 'ACCESO_SECRETO_SUPERADMIN',
            'tabla' => 'usuarios',
            'registro_id' => $user->id,
            'datos_nuevos' => ['identificador' => 'Usuario0', 'tipo' => 'SUPER_ADMIN_LOGIN'],
            'direccion_ip' => request()->ip(),
            'agente_usuario' => request()->userAgent(),
        ]);

        return $this->redirectRoute('admin.super_root', navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.login-secreto-super-admin');
    }
}
