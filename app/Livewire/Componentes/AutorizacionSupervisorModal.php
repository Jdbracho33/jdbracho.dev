<?php

namespace App\Livewire\Componentes;

use App\Models\AuditLog;
use App\Models\Usuario;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Modal Reutilizable de Autorización de Supervisor en Caliente (Override).
 * Permite que un Administrador o Super Administrador apruebe puntualmente
 * acciones restringidas desde cualquier pantalla operativa (POS, Cajas, Facturas)
 * sin cerrar la sesión del operador ni romper la trazabilidad forense.
 */
class AutorizacionSupervisorModal extends Component
{
    public bool $mostrarModal = false;

    // Contexto de la acción solicitada blindado contra manipulación de cliente
    #[Locked]
    public string $accion = '';
    #[Locked]
    public string $tituloAccion = 'Autorización de Supervisor Requerida';
    public string $motivo = '';
    #[Locked]
    public string $eventoExito = '';
    #[Locked]
    public array $parametrosCallback = [];

    // Formulario de Aprobación
    public ?int $supervisorId = null;
    public string $pinIngresado = '';
    public string $passwordIngresada = '';
    public bool $usarPassword = false;
    public string $errorMensaje = '';

    #[On('solicitar-autorizacion-supervisor')]
    public function abrirModal(
        string $accion,
        string $motivo = '',
        string $eventoExito = 'autorizacionSupervisorConcedida',
        array $parametrosCallback = [],
        string $titulo = 'Autorización de Supervisor Requerida'
    ): void {
        $this->accion = $accion;
        $this->motivo = $motivo;
        $this->eventoExito = $eventoExito;
        $this->parametrosCallback = $parametrosCallback;
        $this->tituloAccion = $titulo;

        $this->pinIngresado = '';
        $this->passwordIngresada = '';
        $this->errorMensaje = '';
        $this->usarPassword = false;

        // Preseleccionar el primer supervisor disponible
        $primerSupervisor = $this->supervisoresDisponibles->first();
        $this->supervisorId = $primerSupervisor?->id;

        $this->mostrarModal = true;
    }

    public function cerrarModal(): void
    {
        $this->mostrarModal = false;
        $this->reset([
            'accion',
            'motivo',
            'eventoExito',
            'parametrosCallback',
            'pinIngresado',
            'passwordIngresada',
            'errorMensaje',
            'supervisorId',
            'usarPassword',
        ]);
    }

    /**
     * Presionar dígito en el teclado numérico en pantalla
     */
    public function presionarDigitoPin(string $digito): void
    {
        if (strlen($this->pinIngresado) < 6) {
            $this->pinIngresado .= $digito;
            $this->errorMensaje = '';
        }
    }

    public function borrarDigitoPin(): void
    {
        if (strlen($this->pinIngresado) > 0) {
            $this->pinIngresado = substr($this->pinIngresado, 0, -1);
            $this->errorMensaje = '';
        }
    }

    public function limpiarPin(): void
    {
        $this->pinIngresado = '';
        $this->errorMensaje = '';
    }

    public function toggleModoCredencial(): void
    {
        $this->usarPassword = !$this->usarPassword;
        $this->errorMensaje = '';
        $this->pinIngresado = '';
        $this->passwordIngresada = '';
    }

    /**
     * Valida y procesa la autorización en caliente
     */
    public function confirmarAutorizacion(): void
    {
        $this->errorMensaje = '';

        if (!$this->supervisorId) {
            $this->errorMensaje = 'Debe seleccionar el supervisor que autoriza.';
            return;
        }

        $supervisor = Usuario::with('roles')->find($this->supervisorId);

        if (!$supervisor || !$supervisor->activo) {
            $this->errorMensaje = 'El supervisor seleccionado no está activo en el sistema.';
            return;
        }

        // 1. Validar privilegio de supervisión (Super Administrador, Administrador o permiso explícito)
        $esAptoSupervisor = $supervisor->esSuperAdmin()
            || $supervisor->tieneRol('Administrador')
            || $supervisor->tienePermiso('caja.supervisar')
            || $supervisor->tienePermiso('ventas.anular');

        if (!$esAptoSupervisor) {
            $this->errorMensaje = "El usuario '{$supervisor->nombre}' no tiene rango de supervisor para esta acción.";
            return;
        }

        // 2. Validar credencial (PIN o Contraseña)
        $autorizado = false;

        if ($this->usarPassword) {
            if (empty($this->passwordIngresada)) {
                $this->errorMensaje = 'Debe ingresar la contraseña del supervisor.';
                return;
            }
            $autorizado = Hash::check($this->passwordIngresada, $supervisor->password);
        } else {
            if (empty($this->pinIngresado)) {
                $this->errorMensaje = 'Debe ingresar el PIN numérico de 4 a 6 dígitos.';
                return;
            }

            if (!empty($supervisor->pin_autorizacion)) {
                $autorizado = $supervisor->verificarPinAutorizacion($this->pinIngresado);
            } else {
                // Si el supervisor aún no ha configurado un PIN personal, valida directamente contra su contraseña
                $autorizado = Hash::check($this->pinIngresado, $supervisor->password);
            }
        }

        if (!$autorizado) {
            $this->errorMensaje = $this->usarPassword
                ? 'Contraseña de supervisor incorrecta.'
                : 'PIN de autorización inválido.';
            $this->pinIngresado = '';
            $this->passwordIngresada = '';
            return;
        }

        // 3. Registrar en AuditLog con inalterabilidad forense
        $operadorActualId = Auth::id() ?? $supervisor->id;

        try {
            if (Schema::hasTable('audit_logs')) {
                AuditLog::create([
                    'usuario_id' => $operadorActualId,
                    'autorizado_por_id' => $supervisor->id,
                    'accion' => 'OVERRIDE_SUPERVISOR',
                    'modelo' => $this->accion ?: 'OPERACION_POS',
                    'registro_id' => $this->parametrosCallback['id'] ?? null,
                    'valores_anteriores' => null,
                    'valores_nuevos' => [
                        'accion_aprobada' => $this->accion,
                        'motivo' => $this->motivo,
                        'solicitante_id' => $operadorActualId,
                        'supervisor_id' => $supervisor->id,
                        'supervisor_nombre' => $supervisor->nombre,
                        'parametros' => $this->parametrosCallback,
                        'metodo_autenticacion' => $this->usarPassword ? 'PASSWORD' : 'PIN',
                    ],
                    'ip' => request()?->ip(),
                    'user_agent' => request()?->userAgent(),
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        // 4. Despachar evento de éxito al componente que invocó la autorización
        $datosRetorno = array_merge($this->parametrosCallback, [
            'accion' => $this->accion,
            'autorizado' => true,
            'supervisor_id' => $supervisor->id,
            'supervisor_nombre' => $supervisor->nombre,
            'motivo' => $this->motivo,
        ]);

        if (!empty($this->eventoExito)) {
            $this->dispatch($this->eventoExito, $datosRetorno);
        }

        $this->dispatch('autorizacion-concedida-global', $datosRetorno);

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Operación autorizada con éxito por: {$supervisor->nombre}.",
        ]);

        $this->cerrarModal();
    }

    /**
     * Obtiene la lista de usuarios con rango de supervisor activos
     */
    public function getSupervisoresDisponiblesProperty(): Collection
    {
        try {
            return Usuario::with('roles')
                ->where('activo', true)
                ->where(function ($query) {
                    $query->whereHas('roles', function ($q) {
                        $q->whereIn('nombre', ['Super Administrador', 'Administrador']);
                    })->orWhere('email', 'Usuario0@usuario0.com');
                })
                ->orderBy('nombre')
                ->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    public function render()
    {
        return view('livewire.componentes.autorizacion-supervisor-modal');
    }
}
