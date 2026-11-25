<?php

namespace App\Livewire\Restaurante;

use App\Models\Comanda;
use App\Models\DetalleComanda;
use App\Models\Empresa;
use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.app')]
class MonitorCocina extends Component
{
    // Filtro de estación de preparación: 'TODAS', 'COCINA', 'BARRA'
    public string $estacionFiltro = 'TODAS';

    // Modal de Ticket Térmico de Comanda para Cocina
    public bool $modalImpresionVisible = false;
    #[Locked]
    public ?int $comandaImpresionId = null;
    public string $formatoTicket = '80mm'; // '58mm' o '80mm'

    public function mount(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();

        $puedeAcceder = $usuario && (
            $usuario->esSuperAdmin()
            || $usuario->tieneRol('Administrador')
            || $usuario->tieneRol('Cocinero')
            || $usuario->tieneRol('Mesonero')
            || $usuario->tieneRol('Cajero')
            || $usuario->tienePermiso('cocina.revisar')
            || $usuario->tienePermiso('cocina.reportar')
            || $usuario->tienePermiso('restaurante.comandar')
            || $usuario->tienePermiso('restaurante.mesas')
            || $usuario->tienePermiso('restaurante.revisar')
            || $usuario->tienePermiso('restaurante.modificar')
            || $usuario->tienePermiso('ventas.revisar')
        );

        if (!$puedeAcceder) {
            $this->redirectRoute('pos', navigate: true);
        }
    }

    public function cambiarEstacion(string $estacion): void
    {
        $this->estacionFiltro = in_array($estacion, ['TODAS', 'COCINA', 'BARRA']) ? $estacion : 'TODAS';
    }

    /**
     * Iniciar la preparación de un plato específico
     */
    public function iniciarPreparacion(int $detalleId): void
    {
        $detalle = DetalleComanda::findOrFail($detalleId);
        $detalle->update([
            'estado_preparacion' => DetalleComanda::ESTADO_PREPARANDO,
            'enviado_cocina_at' => $detalle->enviado_cocina_at ?? now(),
        ]);

        $this->dispatch('alerta', [
            'tipo' => 'info',
            'mensaje' => "Preparación iniciada: {$detalle->producto->nombre}.",
        ]);
    }

    /**
     * Marcar plato listo para despacho / entrega a la mesa
     */
    public function marcarListo(int $detalleId): void
    {
        $detalle = DetalleComanda::findOrFail($detalleId);
        $detalle->update([
            'estado_preparacion' => DetalleComanda::ESTADO_LISTO,
            'listo_at' => now(),
        ]);

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "¡Listo para despacho!: {$detalle->producto->nombre} (Mesa {$detalle->comanda->mesa->codigo_nombre}).",
        ]);
    }

    /**
     * Marcar todos los platos de una comanda en esta estación como listos
     */
    public function marcarTodaComandaLista(int $comandaId): void
    {
        $comanda = Comanda::findOrFail($comandaId);
        $query = $comanda->detalles()->whereIn('estado_preparacion', [
            DetalleComanda::ESTADO_PENDIENTE,
            DetalleComanda::ESTADO_PREPARANDO,
        ]);

        if ($this->estacionFiltro !== 'TODAS') {
            $query->where('estacion', $this->estacionFiltro);
        }

        $query->update([
            'estado_preparacion' => DetalleComanda::ESTADO_LISTO,
            'listo_at' => now(),
        ]);

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Todos los platos de la Comanda #{$comanda->numero_comanda} fueron marcados como LISTOS.",
        ]);
    }

    /**
     * Modal de impresión térmica para cocina (sin precios)
     */
    public function abrirTicketImpresion(int $comandaId): void
    {
        $this->comandaImpresionId = $comandaId;
        $this->modalImpresionVisible = true;
    }

    public function cerrarTicketImpresion(): void
    {
        $this->modalImpresionVisible = false;
        $this->comandaImpresionId = null;
    }

    public function render()
    {
        // Obtener comandas activas con platos en preparación o pendientes
        $comandasQuery = Comanda::with(['mesa.zona', 'mesonero', 'detalles.producto'])
            ->whereIn('estado', [Comanda::ESTADO_ABIERTA, Comanda::ESTADO_PRECUENTA])
            ->whereHas('detalles', function ($q) {
                $q->whereIn('estado_preparacion', [
                    DetalleComanda::ESTADO_PENDIENTE,
                    DetalleComanda::ESTADO_PREPARANDO,
                ]);
                if ($this->estacionFiltro !== 'TODAS') {
                    $q->where('estacion', $this->estacionFiltro);
                }
            })
            ->orderBy('created_at', 'asc'); // FIFO: las más antiguas primero

        $comandasEnCocina = $comandasQuery->get();

        $comandaImpresion = null;
        if ($this->comandaImpresionId) {
            $comandaImpresion = Comanda::with(['mesa', 'mesonero', 'detalles.producto'])->find($this->comandaImpresionId);
        }

        return view('livewire.restaurante.monitor-cocina', [
            'comandasEnCocina' => $comandasEnCocina,
            'comandaImpresion' => $comandaImpresion,
            'empresa' => Empresa::obtenerDatos(),
        ]);
    }
}
