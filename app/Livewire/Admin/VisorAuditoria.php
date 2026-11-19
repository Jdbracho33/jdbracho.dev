<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class VisorAuditoria extends Component
{
    use WithPagination;

    // Filtros de Búsqueda
    public string $busqueda = '';
    public ?int $usuarioId = null;
    public ?int $autorizadoPorId = null;
    public string $accionFiltro = '';
    public string $modeloFiltro = '';
    public ?string $fechaDesde = null;
    public ?string $fechaHasta = null;

    // Modal de Inspección Forense Detallada
    public bool $mostrarModalDetalle = false;
    #[Locked]
    public ?int $logSeleccionadoId = null;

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
        ]);
        $this->fechaDesde = now()->subDays(30)->toDateString();
        $this->fechaHasta = now()->toDateString();
        $this->resetPage();
    }

    public function inspeccionarLog(int $id): void
    {
        $this->logSeleccionadoId = $id;
        $this->mostrarModalDetalle = true;
    }

    public function cerrarModalDetalle(): void
    {
        $this->mostrarModalDetalle = false;
        $this->logSeleccionadoId = null;
    }

    public function render()
    {
        $query = AuditLog::with(['usuario:id,nombre,email', 'autorizadoPor:id,nombre,email'])->orderByDesc('id');

        if (trim($this->busqueda) !== '') {
            $term = trim($this->busqueda);
            $query->where(function ($q) use ($term) {
                $q->where('accion', 'like', "%{$term}%")
                  ->orWhere('modelo', 'like', "%{$term}%")
                  ->orWhere('ip', 'like', "%{$term}%")
                  ->orWhere('registro_id', 'like', "%{$term}%")
                  ->orWhereHas('usuario', fn($u) => $u->where('nombre', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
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

        $logSeleccionado = $this->logSeleccionadoId ? AuditLog::with(['usuario:id,nombre,email', 'autorizadoPor:id,nombre,email'])->find($this->logSeleccionadoId) : null;

        $usuariosFiltro = collect();
        $modelosDisponibles = collect();
        $accionesDisponibles = collect();

        try {
            if (Schema::hasTable('audit_logs')) {
                $modelosDisponibles = AuditLog::select('modelo')->distinct()->pluck('modelo');
                $accionesDisponibles = AuditLog::select('accion')->distinct()->pluck('accion');
            }

            if (Schema::hasTable('usuarios')) {
                $usuariosFiltro = Usuario::select(['id', 'nombre', 'email'])->orderBy('nombre')->get();
            }
        } catch (\Throwable $e) {
            // Tolerante en entornos sin base de datos activa
        }

        return view('livewire.admin.visor-auditoria', [
            'logs' => $query->paginate(15),
            'logSeleccionado' => $logSeleccionado,
            'usuariosFiltro' => $usuariosFiltro,
            'modelosDisponibles' => $modelosDisponibles,
            'accionesDisponibles' => $accionesDisponibles,
        ]);
    }
}
