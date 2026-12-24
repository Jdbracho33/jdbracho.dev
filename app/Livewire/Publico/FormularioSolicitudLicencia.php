<?php

namespace App\Livewire\Publico;

use App\Enums\EstadoSolicitudLicenciaEnum;
use App\Mail\NuevaSolicitudLicenciaAdminMail;
use App\Models\ConfiguracionSitio;
use App\Models\Programa;
use App\Models\SolicitudLicencia;
use App\Models\Usuario;
use App\Services\ServicioCorreoPlataforma;
use App\Services\ServicioVisibilidadContenido;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class FormularioSolicitudLicencia extends Component
{
    #[Locked]
    public int $programaId;

    public string $nombre = '';

    public string $empresa = '';

    public string $rif = '';

    public string $correo = '';

    public string $whatsapp = '';

    public string $plan_solicitado = 'Licencia Comercial Estándar';

    public string $mensaje = '';

    #[Locked]
    public bool $enviado = false;

    public function mount(int $programaId): void
    {
        $programa = $this->obtenerProgramaAutorizado($programaId);
        $this->programaId = $programa->id;

        if ($usuario = Auth::user()) {
            $this->nombre = $usuario->nombre;
            $this->correo = $usuario->email;
            $this->whatsapp = (string) ($usuario->telefono ?? '');
        }
    }

    public function enviarSolicitud(): void
    {
        $this->obtenerProgramaAutorizado($this->programaId);

        $claveThrottle = 'solicitud-licencia:'.request()->ip();
        if (RateLimiter::tooManyAttempts($claveThrottle, 5)) {
            $segundos = RateLimiter::availableIn($claveThrottle);
            throw ValidationException::withMessages([
                'correo' => "Has enviado varias solicitudes recientes. Intenta de nuevo en {$segundos} segundos.",
            ]);
        }

        $datos = $this->validate([
            'nombre' => ['required', 'string', 'min:3', 'max:120'],
            'empresa' => ['nullable', 'string', 'max:140'],
            'rif' => ['nullable', 'string', 'max:30'],
            'correo' => ['required', 'email', 'max:150'],
            'whatsapp' => ['required', 'string', 'min:7', 'max:35'],
            'plan_solicitado' => ['required', 'string', 'max:80'],
            'mensaje' => ['nullable', 'string', 'max:1500'],
        ], [
            'nombre.required' => 'Ingresa tu nombre o contacto.',
            'correo.required' => 'El correo electrónico es obligatorio.',
            'whatsapp.required' => 'Indica tu número de WhatsApp para responderte.',
        ]);

        RateLimiter::hit($claveThrottle, 300);

        $solicitud = SolicitudLicencia::query()->create([
            'programa_id' => $this->programaId,
            'usuario_id' => Auth::id(),
            'nombre' => trim($datos['nombre']),
            'empresa' => trim((string) $datos['empresa']) !== '' ? trim((string) $datos['empresa']) : null,
            'rif' => trim((string) $datos['rif']) !== '' ? strtoupper(trim((string) $datos['rif'])) : null,
            'correo' => strtolower(trim($datos['correo'])),
            'whatsapp' => trim($datos['whatsapp']),
            'plan_solicitado' => trim($datos['plan_solicitado']),
            'mensaje' => trim((string) $datos['mensaje']) !== '' ? trim((string) $datos['mensaje']) : null,
            'estado_solicitud_id' => EstadoSolicitudLicenciaEnum::PENDIENTE->value,
        ]);

        // Notificar al correo administrativo configurado si es válido
        $config = ConfiguracionSitio::obtener();
        $correoAdmin = trim((string) ($config->email_contacto ?: $config->mail_remitente_correo ?: ($config->mail_driver === 'smtp' ? $config->mail_usuario : '') ?: ''));
        if ($correoAdmin !== '' && filter_var($correoAdmin, FILTER_VALIDATE_EMAIL)) {
            ServicioCorreoPlataforma::despachar($correoAdmin, new NuevaSolicitudLicenciaAdminMail($solicitud), false, $config);
        }

        $this->enviado = true;
        $this->reset(['empresa', 'rif', 'mensaje']);
        $this->dispatch('alerta', mensaje: 'Solicitud de licencia enviada correctamente. Te contactaremos pronto.', tipo: 'success');
    }

    private function obtenerProgramaAutorizado(int $programaId): Programa
    {
        $programa = Programa::query()->findOrFail($programaId);
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        $esEditorial = $usuario instanceof Usuario && $usuario->esEquipoEditorialActivo();

        if (! $programa->estaPublicado() && ! $esEditorial) {
            abort(404);
        }

        if (! app(ServicioVisibilidadContenido::class)->puedeAcceder($programa->visibilidad_id, $usuario)) {
            abort(403, 'No tienes autorización para solicitar licencias de este programa.');
        }

        return $programa;
    }

    public function render()
    {
        return view('livewire.publico.formulario-solicitud-licencia');
    }
}
