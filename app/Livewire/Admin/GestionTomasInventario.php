<?php

namespace App\Livewire\Admin;

use App\Models\BitacoraAuditoria;
use App\Models\Deposito;
use App\Models\DetalleTomaInventario;
use App\Models\InventarioDeposito;
use App\Models\Producto;
use App\Models\TomaInventario;
use App\Models\Usuario;
use App\Services\KardexInventarioService;
use App\Services\ServicioPeriodoFiscal;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class GestionTomasInventario extends Component
{
    use WithPagination;

    // Filtros de Lista
    public string $busqueda = '';
    public string $estadoFiltro = '';
    public ?int $depositoFiltro = null;

    // Modal Iniciar Nueva Toma
    public bool $mostrarModalIniciar = false;
    public ?int $nuevoDepositoId = null;
    public string $nuevaDescripcion = '';
    public string $nuevasObservaciones = '';
    public bool $conteoACiegas = false;

    // Vista de Trabajo / Detalle de Toma Activa
    #[Locked]
    public ?int $tomaSeleccionadaId = null;
    public string $busquedaProductoDetalle = '';
    public array $conteoEnEdicion = []; // [$detalleId => cantidad]

    // Modal de Confirmación y Cierre de Ajustes
    public bool $mostrarModalAjustar = false;
    public string $motivoAjuste = '';

    public function mount(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();

        $puedeAcceder = $usuario && (
            $usuario->esSuperAdmin()
            || $usuario->tieneRol('Administrador')
            || $usuario->tieneRol('Almacenista')
            || $usuario->tieneRol('Contador')
            || $usuario->tienePermiso('inventario.conteo')
            || $usuario->tienePermiso('inventario.revisar')
        );

        if (!$puedeAcceder) {
            $this->redirectRoute('pos', navigate: true);
            return;
        }

        $primerDep = Deposito::where('activo', true)->first();
        if ($primerDep) {
            $this->nuevoDepositoId = $primerDep->id;
        }
    }

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function abrirModalIniciar(): void
    {
        $this->nuevaDescripcion = 'Toma física mensual ' . now()->translatedFormat('F Y');
        $this->nuevasObservaciones = '';
        $this->conteoACiegas = false;
        $this->resetErrorBag();
        $this->mostrarModalIniciar = true;
    }

    public function cerrarModalIniciar(): void
    {
        $this->mostrarModalIniciar = false;
        $this->resetErrorBag();
    }

    public function iniciarToma(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('inventario.conteo'))) {
            $this->dispatch('alerta', ['tipo' => 'error', 'mensaje' => 'No posee autorización para iniciar tomas de inventario.']);
            return;
        }

        $this->validate([
            'nuevoDepositoId' => 'required|exists:depositos,id',
            'nuevaDescripcion' => 'required|string|min:4|max:180',
            'nuevasObservaciones' => 'nullable|string|max:500',
        ]);

        try {
            $toma = DB::transaction(function () use ($usuario) {
                $codigo = 'TOMA-' . now()->format('Ymd') . '-' . str_pad((string) (TomaInventario::count() + 1), 4, '0', STR_PAD_LEFT);

                $toma = TomaInventario::create([
                    'codigo_conteo' => $codigo,
                    'deposito_id' => $this->nuevoDepositoId,
                    'descripcion' => trim($this->nuevaDescripcion),
                    'fecha_inicio' => now(),
                    'estado' => 'EN_PROCESO',
                    'usuario_id' => $usuario->id,
                    'observaciones' => trim($this->nuevasObservaciones) ?: ($this->conteoACiegas ? 'MODO: Conteo a Ciegas' : null),
                ]);

                // Pre-cargar todos los productos activos con su stock teórico
                $productos = Producto::where('activo', true)->get();

                foreach ($productos as $p) {
                    $stockTeorico = InventarioDeposito::where('producto_id', $p->id)
                        ->where('deposito_id', $this->nuevoDepositoId)
                        ->value('cantidad_disponible') ?? 0.0;

                    $costoUnit = (float) ($p->costo_promedio ?? 0.0);

                    DetalleTomaInventario::create([
                        'toma_inventario_id' => $toma->id,
                        'producto_id' => $p->id,
                        'stock_teorico' => $stockTeorico,
                        'conteo_fisico' => $this->conteoACiegas ? 0.0 : $stockTeorico,
                        'diferencia' => $this->conteoACiegas ? -$stockTeorico : 0.0,
                        'costo_unitario' => $costoUnit,
                        'impacto_financiero' => $this->conteoACiegas ? round(-$stockTeorico * $costoUnit, 2) : 0.0,
                    ]);
                }

                BitacoraAuditoria::registrar(
                    'INVENTARIO',
                    'INICIAR_TOMA_FISICA',
                    'tomas_inventario',
                    $toma->id,
                    "Iniciada toma física #{$toma->codigo_conteo} en depósito ID {$this->nuevoDepositoId}",
                    null,
                    ['codigo' => $toma->codigo_conteo, 'deposito_id' => $this->nuevoDepositoId, 'ciegas' => $this->conteoACiegas],
                    $usuario->id
                );

                return $toma;
            });

            $this->cerrarModalIniciar();
            $this->seleccionarToma($toma->id);
            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "¡Toma de inventario #{$toma->codigo_conteo} iniciada con éxito! Ingrese los conteos físicos.",
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al iniciar toma de inventario: ' . $e->getMessage(),
            ]);
        }
    }

    public function seleccionarToma(int $id): void
    {
        $this->tomaSeleccionadaId = $id;
        $this->busquedaProductoDetalle = '';
        $this->conteoEnEdicion = [];

        $toma = TomaInventario::with('detalles')->findOrFail($id);
        foreach ($toma->detalles as $det) {
            $this->conteoEnEdicion[$det->id] = (float) $det->conteo_fisico;
        }
    }

    public function volverALista(): void
    {
        $this->tomaSeleccionadaId = null;
        $this->conteoEnEdicion = [];
        $this->busquedaProductoDetalle = '';
    }

    public function guardarConteoItem(int $detalleId): void
    {
        $detalle = DetalleTomaInventario::with('tomaInventario')->findOrFail($detalleId);

        if ($detalle->tomaInventario->estado !== 'EN_PROCESO') {
            $this->dispatch('alerta', ['tipo' => 'warning', 'mensaje' => 'Esta toma ya está cerrada o cancelada.']);
            return;
        }

        $cantContada = isset($this->conteoEnEdicion[$detalleId]) ? (float) $this->conteoEnEdicion[$detalleId] : 0.0;
        if ($cantContada < 0) {
            $cantContada = 0.0;
            $this->conteoEnEdicion[$detalleId] = 0.0;
        }

        $stockTeorico = (float) $detalle->stock_teorico;
        $diferencia = round($cantContada - $stockTeorico, 4);
        $impacto = round($diferencia * (float) $detalle->costo_unitario, 2);

        $detalle->update([
            'conteo_fisico' => $cantContada,
            'diferencia' => $diferencia,
            'impacto_financiero' => $impacto,
        ]);

        $this->dispatch('alerta', [
            'tipo' => 'info',
            'mensaje' => 'Conteo físico actualizado.',
        ]);
    }

    public function abrirModalAjustar(): void
    {
        if (!$this->tomaSeleccionadaId) {
            return;
        }

        $toma = TomaInventario::with('detalles.producto')->findOrFail($this->tomaSeleccionadaId);
        if ($toma->estado !== 'EN_PROCESO') {
            $this->dispatch('alerta', ['tipo' => 'warning', 'mensaje' => 'Esta toma ya no se encuentra en proceso.']);
            return;
        }

        $this->motivoAjuste = 'Ajuste de inventario según toma física #' . $toma->codigo_conteo;
        $this->mostrarModalAjustar = true;
    }

    public function cerrarModalAjustar(): void
    {
        $this->mostrarModalAjustar = false;
        $this->motivoAjuste = '';
    }

    public function aplicarAjustes(KardexInventarioService $kardexService): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('inventario.conteo'))) {
            $this->dispatch('alerta', ['tipo' => 'error', 'mensaje' => 'No posee autorización para aplicar ajustes de inventario.']);
            return;
        }

        try {
            ServicioPeriodoFiscal::validarFechaAbierta(now());

            DB::transaction(function () use ($kardexService, $usuario) {
                $toma = TomaInventario::with('detalles.producto')->lockForUpdate()->findOrFail($this->tomaSeleccionadaId);

                if ($toma->estado !== 'EN_PROCESO') {
                    throw new Exception("La toma de inventario ya fue cerrada o no se encuentra en estado 'EN_PROCESO'.");
                }

                $ajustesAplicados = 0;

                foreach ($toma->detalles as $det) {
                    $diferencia = (float) $det->diferencia;

                    if (abs($diferencia) > 0.0001) {
                        $kardexService->registrarAjusteInventario(
                            $det->producto_id,
                            $toma->deposito_id,
                            $diferencia,
                            $usuario->id,
                            trim($this->motivoAjuste) ?: "Ajuste por Toma Física #{$toma->codigo_conteo}",
                            $toma->id
                        );
                        $ajustesAplicados++;
                    }
                }

                $toma->update([
                    'estado' => 'AJUSTADO',
                    'fecha_cierre' => now(),
                    'observaciones' => ($toma->observaciones ? $toma->observaciones . " | " : "") . "Ajustes aplicados por {$usuario->nombre}: {$ajustesAplicados} ítems ajustados.",
                ]);

                BitacoraAuditoria::registrar(
                    'INVENTARIO',
                    'APLICAR_AJUSTES_TOMA',
                    'tomas_inventario',
                    $toma->id,
                    "Ajustes de inventario aplicados sobre {$ajustesAplicados} productos según toma #{$toma->codigo_conteo}",
                    ['estado' => 'EN_PROCESO'],
                    ['estado' => 'AJUSTADO', 'items_ajustados' => $ajustesAplicados],
                    $usuario->id
                );
            });

            $this->cerrarModalAjustar();
            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => '¡Ajustes de inventario aplicados exitosamente! Kárdex y stock actualizados.',
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al aplicar ajustes: ' . $e->getMessage(),
            ]);
        }
    }

    public function cancelarToma(int $tomaId): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('inventario.conteo'))) {
            $this->dispatch('alerta', ['tipo' => 'error', 'mensaje' => 'No posee autorización para cancelar tomas.']);
            return;
        }

        try {
            DB::transaction(function () use ($tomaId, $usuario) {
                $toma = TomaInventario::lockForUpdate()->findOrFail($tomaId);

                if ($toma->estado !== 'EN_PROCESO') {
                    throw new Exception("Solo se pueden cancelar tomas de inventario que estén en estado 'EN_PROCESO'.");
                }

                $toma->update([
                    'estado' => 'CANCELADO',
                    'fecha_cierre' => now(),
                ]);

                BitacoraAuditoria::registrar(
                    'INVENTARIO',
                    'CANCELAR_TOMA_FISICA',
                    'tomas_inventario',
                    $toma->id,
                    "Cancelación de toma física #{$toma->codigo_conteo} sin aplicar cambios al inventario",
                    ['estado' => 'EN_PROCESO'],
                    ['estado' => 'CANCELADO'],
                    $usuario->id
                );
            });

            if ($this->tomaSeleccionadaId === $tomaId) {
                $this->volverALista();
            }

            $this->dispatch('alerta', [
                'tipo' => 'info',
                'mensaje' => 'Toma de inventario cancelada sin alterar las existencias.',
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al cancelar la toma: ' . $e->getMessage(),
            ]);
        }
    }

    public function render()
    {
        $depositosDisponibles = Deposito::where('activo', true)->orderBy('nombre')->get();

        // Si hay una toma seleccionada, mostrar la hoja de trabajo detallada
        if ($this->tomaSeleccionadaId) {
            $tomaActiva = TomaInventario::with([
                'deposito:id,nombre',
                'usuario:id,nombre',
            ])->find($this->tomaSeleccionadaId);

            $queryDetalles = DetalleTomaInventario::with(['producto.unidadMedida'])
                ->where('toma_inventario_id', $this->tomaSeleccionadaId);

            if (trim($this->busquedaProductoDetalle) !== '') {
                $term = trim($this->busquedaProductoDetalle);
                $queryDetalles->whereHas('producto', function ($q) use ($term) {
                    $q->whereLike('nombre', "%{$term}%", caseSensitive: false)
                      ->orWhereLike('codigo_interno', "%{$term}%", caseSensitive: false)
                      ->orWhereLike('codigo_barras', "%{$term}%", caseSensitive: false);
                });
            }

            $detalles = $queryDetalles->paginate(20);

            $esConteoACiegas = $tomaActiva ? str_contains((string) $tomaActiva->observaciones, 'Conteo a Ciegas') : false;

            // Totales de discrepancias
            $totalSobrante = DetalleTomaInventario::where('toma_inventario_id', $this->tomaSeleccionadaId)->where('diferencia', '>', 0)->count();
            $totalFaltante = DetalleTomaInventario::where('toma_inventario_id', $this->tomaSeleccionadaId)->where('diferencia', '<', 0)->count();
            $impactoNeto = (float) DetalleTomaInventario::where('toma_inventario_id', $this->tomaSeleccionadaId)->sum('impacto_financiero');

            return view('livewire.admin.gestion-tomas-inventario', [
                'tomaActiva' => $tomaActiva,
                'detalles' => $detalles,
                'esConteoACiegas' => $esConteoACiegas,
                'totalSobrante' => $totalSobrante,
                'totalFaltante' => $totalFaltante,
                'impactoNeto' => $impactoNeto,
                'depositosDisponibles' => $depositosDisponibles,
                'tomas' => null,
            ]);
        }

        // Vista de lista general de tomas
        $queryTomas = TomaInventario::with(['deposito:id,nombre', 'usuario:id,nombre', 'detalles'])->orderByDesc('id');

        if (trim($this->busqueda) !== '') {
            $term = trim($this->busqueda);
            $queryTomas->where(function ($q) use ($term) {
                $q->whereLike('codigo_conteo', "%{$term}%", caseSensitive: false)
                  ->orWhereLike('descripcion', "%{$term}%", caseSensitive: false)
                  ->orWhereHas('deposito', fn($d) => $d->whereLike('nombre', "%{$term}%", caseSensitive: false));
            });
        }

        if ($this->estadoFiltro !== '') {
            $queryTomas->where('estado', $this->estadoFiltro);
        }

        if ($this->depositoFiltro) {
            $queryTomas->where('deposito_id', $this->depositoFiltro);
        }

        $tomas = $queryTomas->paginate(12);

        return view('livewire.admin.gestion-tomas-inventario', [
            'tomas' => $tomas,
            'depositosDisponibles' => $depositosDisponibles,
            'tomaActiva' => null,
            'detalles' => null,
        ]);
    }
}
