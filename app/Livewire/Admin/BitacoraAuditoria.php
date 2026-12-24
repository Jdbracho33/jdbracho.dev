<?php

namespace App\Livewire\Admin;

use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Traits\ConOrdenamientoTabla;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin', ['titulo' => 'Bitácora de Auditoría Inmutable', 'moduloActivo' => 'auditoria'])]
class BitacoraAuditoria extends Component
{
    use ConOrdenamientoTabla;
    use WithPagination;

    public string $busqueda = '';

    public string $filtroAccion = '';

    public function mount(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('usuarios.ver')) {
            abort(403, 'No tienes permisos para consultar la bitácora de auditoría.');
        }
    }

    public function updatedBusqueda(): void
    {
        $this->resetPage();
    }

    public function updatedFiltroAccion(): void
    {
        $this->resetPage();
    }

    protected function columnasOrdenables(): array
    {
        return [
            'created_at' => 'created_at',
            'accion' => 'accion',
            'direccion_ip' => 'direccion_ip',
        ];
    }

    public function render()
    {
        /** @var Usuario|null $usuarioActual */
        $usuarioActual = Auth::user();
        if (! $usuarioActual || ! $usuarioActual->tienePermiso('usuarios.ver')) {
            abort(403, 'No tienes permisos para consultar la bitácora de auditoría.');
        }

        $termino = trim($this->busqueda);
        $terminoSeguro = addcslashes($termino, '%_\\');

        $consulta = RegistroAuditoria::query()
            ->with('usuario')
            ->when($this->filtroAccion !== '', fn ($q) => $q->where('accion', $this->filtroAccion))
            ->when($termino !== '', fn ($q) => $q->where(fn ($s) => $s
                ->whereLike('accion', "%{$terminoSeguro}%")
                ->orWhereLike('descripcion', "%{$terminoSeguro}%")
                ->orWhereLike('direccion_ip', "%{$terminoSeguro}%")
                ->orWhereHas('usuario', fn ($u) => $u->whereLike('nombre', "%{$terminoSeguro}%")->orWhereLike('email', "%{$terminoSeguro}%"))
            ));

        $registros = $this->aplicarOrdenamiento($consulta, 'id', 'desc')->paginate(25);

        $acciones = RegistroAuditoria::query()
            ->select('accion')
            ->distinct()
            ->orderBy('accion')
            ->pluck('accion');

        return view('livewire.admin.bitacora-auditoria', [
            'registros' => $registros,
            'acciones' => $acciones,
        ]);
    }
}
