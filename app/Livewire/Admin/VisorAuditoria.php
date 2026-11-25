<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\BitacoraAuditoria;
use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class VisorAuditoria extends Component
{
    use WithPagination;

    // Pestaña Activa: 'datos' (audit_logs) | 'eventos' (bitacoras_auditoria)
    #[Url(as: 'tab')]
    public string $pestanaActiva = 'datos';

    // Filtros de Búsqueda Comunes
    public string $busqueda = '';
    public ?int $usuarioId = null;
    public ?int $autorizadoPorId = null;
    public string $accionFiltro = '';
    public string $modeloFiltro = '';
    public string $moduloFiltroBitacora = '';
    public ?string $fechaDesde = null;
    public ?string $fechaHasta = null;

    // Modal de Inspección Forense Detallada
    public bool $mostrarModalDetalle = false;
    #[Locked]
    public ?int $logSeleccionadoId = null;
    #[Locked]
    public ?int $bitacoraSeleccionadaId = null;

    public function mount(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();

        $puedeAcceder = $usuario && (
            $usuario->esSuperAdmin()
            || $usuario->tieneRol('Administrador')
            || $usuario->tieneRol('Contador')
            || $usuario->tienePermiso('auditoria.revisar')
            || $usuario->tienePermiso('contabilidad.revisar')
        );

        if (!$puedeAcceder) {
            $this->redirectRoute('pos', navigate: true);
            return;
        }

        $this->fechaDesde = now()->subDays(30)->toDateString();
        $this->fechaHasta = now()->toDateString();
    }

    public function cambiarPestana(string $pestana): void
    {
        $this->pestanaActiva = in_array($pestana, ['datos', 'eventos']) ? $pestana : 'datos';
        $this->reset([
            'busqueda',
            'usuarioId',
            'autorizadoPorId',
            'accionFiltro',
            'modeloFiltro',
            'moduloFiltroBitacora',
        ]);
        $this->resetPage();
    }

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function limpiarFiltros(): void
    {
        $this->reset([
            'busqueda',
            'usuarioId',
            'autorizadoPorId',
            'accionFiltro',
            'modeloFiltro',
            'moduloFiltroBitacora',
        ]);
        $this->fechaDesde = now()->subDays(30)->toDateString();
        $this->fechaHasta = now()->toDateString();
        $this->resetPage();
    }

    public function inspeccionarLog(int $id): void
    {
        $this->logSeleccionadoId = $id;
        $this->bitacoraSeleccionadaId = null;
        $this->mostrarModalDetalle = true;
    }

    public function inspeccionarBitacora(int $id): void
    {
        $this->bitacoraSeleccionadaId = $id;
        $this->logSeleccionadoId = null;
        $this->mostrarModalDetalle = true;
    }

    public function cerrarModalDetalle(): void
    {
        $this->mostrarModalDetalle = false;
        $this->logSeleccionadoId = null;
        $this->bitacoraSeleccionadaId = null;
    }

    public function render()
    {
        $usuariosFiltro = collect();
        $modelosDisponibles = collect();
        $accionesDisponibles = collect();
        $modulosBitacoraDisponibles = collect();
        $accionesBitacoraDisponibles = collect();

        try {
            if (Schema::hasTable('usuarios')) {
                $usuariosFiltro = Usuario::select(['id', 'nombre', 'email'])->orderBy('nombre')->get();
            }

            if (Schema::hasTable('audit_logs')) {
                $modelosDisponibles = AuditLog::select('modelo')->distinct()->whereNotNull('modelo')->pluck('modelo');
                $accionesDisponibles = AuditLog::select('accion')->distinct()->whereNotNull('accion')->pluck('accion');
            }

            if (Schema::hasTable('bitacoras_auditoria')) {
                $modulosBitacoraDisponibles = BitacoraAuditoria::select('modulo')->distinct()->whereNotNull('modulo')->pluck('modulo');
                $accionesBitacoraDisponibles = BitacoraAuditoria::select('accion')->distinct()->whereNotNull('accion')->pluck('accion');
            }
        } catch (\Throwable $e) {
            // Tolerante en entornos sin BD activa
        }

        $logs = null;
        $bitacoras = null;

        if ($this->pestanaActiva === 'datos') {
            $query = AuditLog::with(['usuario:id,nombre,email', 'autorizadoPor:id,nombre,email'])->orderByDesc('id');

            if (trim($this->busqueda) !== '') {
                $term = trim($this->busqueda);
                $query->where(function ($q) use ($term) {
                    $q->whereLike('accion', "%{$term}%", caseSensitive: false)
                      ->orWhereLike('modelo', "%{$term}%", caseSensitive: false)
                      ->orWhereLike('ip', "%{$term}%", caseSensitive: false)
                      ->orWhereLike('registro_id', "%{$term}%", caseSensitive: false)
                      ->orWhereHas('usuario', fn($u) => $u->whereLike('nombre', "%{$term}%", caseSensitive: false)->orWhereLike('email', "%{$term}%", caseSensitive: false));
                });
            }

            if ($this->usuarioId) {
                $query->where('usuario_id', $this->usuarioId);
            }

            if ($this->autorizadoPorId) {
                $query->where('autorizado_por_id', $this->autorizadoPorId);
            }

            if ($this->accionFiltro !== '') {
                $query->where('accion', $this->accionFiltro);
            }

            if ($this->modeloFiltro !== '') {
                $query->where('modelo', $this->modeloFiltro);
            }

            if ($this->fechaDesde) {
                $query->whereDate('created_at', '>=', $this->fechaDesde);
            }

            if ($this->fechaHasta) {
                $query->whereDate('created_at', '<=', $this->fechaHasta);
            }

            $logs = $query->paginate(15);
        } else {
            $queryBitacora = BitacoraAuditoria::with('usuario:id,nombre,email')->orderByDesc('id');

            if (trim($this->busqueda) !== '') {
                $term = trim($this->busqueda);
                $queryBitacora->where(function ($q) use ($term) {
                    $q->whereLike('accion', "%{$term}%", caseSensitive: false)
                      ->orWhereLike('modulo', "%{$term}%", caseSensitive: false)
                      ->orWhereLike('tabla', "%{$term}%", caseSensitive: false)
                      ->orWhereLike('direccion_ip', "%{$term}%", caseSensitive: false)
                      ->orWhereLike('registro_id', "%{$term}%", caseSensitive: false)
                      ->orWhereHas('usuario', fn($u) => $u->whereLike('nombre', "%{$term}%", caseSensitive: false)->orWhereLike('email', "%{$term}%", caseSensitive: false));
                });
            }

            if ($this->usuarioId) {
                $queryBitacora->where('usuario_id', $this->usuarioId);
            }

            if ($this->accionFiltro !== '') {
                $queryBitacora->where('accion', $this->accionFiltro);
            }

            if ($this->moduloFiltroBitacora !== '') {
                $queryBitacora->where('modulo', $this->moduloFiltroBitacora);
            }

            if ($this->fechaDesde) {
                $queryBitacora->whereDate('created_at', '>=', $this->fechaDesde);
            }

            if ($this->fechaHasta) {
                $queryBitacora->whereDate('created_at', '<=', $this->fechaHasta);
            }

            $bitacoras = $queryBitacora->paginate(15);
        }

        $logSeleccionado = $this->logSeleccionadoId ? AuditLog::with(['usuario:id,nombre,email', 'autorizadoPor:id,nombre,email'])->find($this->logSeleccionadoId) : null;
        $bitacoraSeleccionada = $this->bitacoraSeleccionadaId ? BitacoraAuditoria::with('usuario:id,nombre,email')->find($this->bitacoraSeleccionadaId) : null;

        return view('livewire.admin.visor-auditoria', [
            'logs' => $logs,
            'bitacoras' => $bitacoras,
            'logSeleccionado' => $logSeleccionado,
            'bitacoraSeleccionada' => $bitacoraSeleccionada,
            'usuariosFiltro' => $usuariosFiltro,
            'modelosDisponibles' => $modelosDisponibles,
            'accionesDisponibles' => $accionesDisponibles,
            'modulosBitacoraDisponibles' => $modulosBitacoraDisponibles,
            'accionesBitacoraDisponibles' => $accionesBitacoraDisponibles,
        ]);
    }
}
