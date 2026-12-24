<?php

namespace App\Livewire\Admin;

use App\Enums\EstadoPagoEnum;
use App\Enums\TipoPagoEnum;
use App\Models\Pago;
use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin', ['titulo' => 'Pagos y Donaciones', 'moduloActivo' => 'pagos'])]
class GestionPagos extends Component
{
    use WithPagination;

    public string $busqueda = '';

    public string $filtroTipo = '';

    public string $filtroEstado = '';

    public function updatedBusqueda(): void
    {
        $this->resetPage();
    }

    public function updatedFiltroTipo(): void
    {
        $this->resetPage();
    }

    public function updatedFiltroEstado(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('configuracion.ver')) {
            abort(403, 'No tienes permisos para acceder al historial de pagos.');
        }

        $termino = trim($this->busqueda);
        $terminoSeguro = addcslashes($termino, '%_\\');

        $pagos = Pago::query()
            ->with(['curso', 'usuario'])
            ->when($this->filtroTipo !== '' && ctype_digit($this->filtroTipo), fn ($q) => $q->where('tipo_pago_id', (int) $this->filtroTipo))
            ->when($this->filtroEstado !== '' && ctype_digit($this->filtroEstado), fn ($q) => $q->where('estado_pago_id', (int) $this->filtroEstado))
            ->when($termino !== '', fn ($q) => $q->where(fn ($s) => $s
                ->whereLike('referencia_local', "%{$terminoSeguro}%")
                ->orWhereLike('pagador_nombre', "%{$terminoSeguro}%")
                ->orWhereLike('pagador_correo', "%{$terminoSeguro}%")
                ->orWhereLike('paypal_order_id', "%{$terminoSeguro}%")
                ->orWhereLike('paypal_capture_id', "%{$terminoSeguro}%")))
            ->latest('id')
            ->paginate(20);

        $completados = Pago::query()->where('estado_pago_id', EstadoPagoEnum::COMPLETADO->value);

        return view('livewire.admin.gestion-pagos', [
            'pagos' => $pagos,
            'tipos' => TipoPagoEnum::opciones(),
            'estados' => EstadoPagoEnum::opciones(),
            'totalRecaudado' => (float) (clone $completados)->sum('monto'),
            'conteoCompletados' => (int) (clone $completados)->count(),
            'totalDonaciones' => (float) (clone $completados)->where('tipo_pago_id', TipoPagoEnum::DONACION->value)->sum('monto'),
            'totalCursos' => (float) (clone $completados)->where('tipo_pago_id', TipoPagoEnum::CURSO->value)->sum('monto'),
        ]);
    }
}
