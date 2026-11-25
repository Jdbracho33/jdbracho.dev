<?php

namespace App\Livewire\Admin;

use App\Models\BitacoraAuditoria;
use App\Models\CorrelativoFiscal;
use App\Models\Deposito;
use App\Models\DetalleMovimientoInventario;
use App\Models\DetalleTrasladoMercancia;
use App\Models\InventarioDeposito;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\TrasladoMercancia;
use App\Models\Usuario;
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
class GestionTraslados extends Component
{
    use WithPagination;

    // Filtros de búsqueda
    public string $busqueda = '';
    public string $estadoFiltro = '';
    public ?int $depositoOrigenFiltro = null;
    public ?int $depositoDestinoFiltro = null;

    // Modal de Nuevo Traslado
    public bool $mostrarModalCrear = false;
    public ?int $depositoOrigenId = null;
    public ?int $depositoDestinoId = null;
    public string $motivo = '';
    public array $items = [];

    // Buscador predictivo de productos para agregar al traslado
    public string $busquedaProducto = '';
    public ?int $productoSeleccionadoId = null;
    public float $cantidadDespacho = 1.0;

    // Modal de Recepción
    public bool $mostrarModalRecepcion = false;
    #[Locked]
    public ?int $trasladoParaRecibirId = null;
    public string $observacionesRecepcion = '';
    public array $cantidadesRecibidas = [];

    // Modal de Visualización Detallada
    public bool $mostrarModalDetalle = false;
    #[Locked]
    public ?int $trasladoSeleccionadoId = null;

    public function mount(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();

        $puedeAcceder = $usuario && (
            $usuario->esSuperAdmin()
            || $usuario->tieneRol('Administrador')
            || $usuario->tieneRol('Almacenista')
            || $usuario->tienePermiso('inventario.trasladar')
            || $usuario->tienePermiso('inventario.revisar')
        );

        if (!$puedeAcceder) {
            $this->redirectRoute('pos', navigate: true);
            return;
        }

        $depositos = Deposito::where('activo', true)->orderBy('nombre')->get();
        if ($depositos->count() >= 2) {
            $this->depositoOrigenId = $depositos[0]->id;
            $this->depositoDestinoId = $depositos[1]->id;
        } elseif ($depositos->count() === 1) {
            $this->depositoOrigenId = $depositos[0]->id;
        }
    }

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function abrirModalCrear(): void
    {
        $this->items = [];
        $this->motivo = '';
        $this->busquedaProducto = '';
        $this->productoSeleccionadoId = null;
        $this->cantidadDespacho = 1.0;
        $this->resetErrorBag();

        $depositos = Deposito::where('activo', true)->orderBy('nombre')->get();
        if ($depositos->count() >= 2 && (!$this->depositoOrigenId || !$this->depositoDestinoId || $this->depositoOrigenId === $this->depositoDestinoId)) {
            $this->depositoOrigenId = $depositos[0]->id;
            $this->depositoDestinoId = $depositos[1]->id;
        }

        $this->mostrarModalCrear = true;
    }

    public function cerrarModalCrear(): void
    {
        $this->mostrarModalCrear = false;
        $this->items = [];
        $this->resetErrorBag();
    }

    public function agregarProducto(): void
    {
        if (!$this->depositoOrigenId) {
            $this->dispatch('alerta', ['tipo' => 'warning', 'mensaje' => 'Seleccione el depósito de origen primero.']);
            return;
        }

        if (!$this->productoSeleccionadoId) {
            $this->dispatch('alerta', ['tipo' => 'warning', 'mensaje' => 'Seleccione un producto para transferir.']);
            return;
        }

        if ($this->cantidadDespacho <= 0) {
            $this->dispatch('alerta', ['tipo' => 'warning', 'mensaje' => 'La cantidad a despachar debe ser mayor a cero.']);
            return;
        }

        $producto = Producto::find($this->productoSeleccionadoId);
        if (!$producto) {
            return;
        }

        // Consultar stock en origen
        $stockOrigen = InventarioDeposito::where('producto_id', $producto->id)
            ->where('deposito_id', $this->depositoOrigenId)
            ->value('cantidad_disponible') ?? 0.0;

        // Validar si ya está en la lista
        foreach ($this->items as $idx => $item) {
            if ($item['producto_id'] === $producto->id) {
                $nuevaCant = $item['cantidad'] + $this->cantidadDespacho;
                if ($nuevaCant > $stockOrigen) {
                    $this->dispatch('alerta', [
                        'tipo' => 'error',
                        'mensaje' => "Stock insuficiente en origen para '{$producto->nombre}'. Disponible: {$stockOrigen}",
                    ]);
                    return;
                }
                $this->items[$idx]['cantidad'] = $nuevaCant;
                $this->reset(['productoSeleccionadoId', 'busquedaProducto', 'cantidadDespacho']);
                $this->cantidadDespacho = 1.0;
                return;
            }
        }

        if ($this->cantidadDespacho > $stockOrigen) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => "Stock insuficiente en origen para '{$producto->nombre}'. Solicitado: {$this->cantidadDespacho}, Disponible: {$stockOrigen}",
            ]);
            return;
        }

        $this->items[] = [
            'producto_id' => $producto->id,
            'codigo' => $producto->codigo_interno ?: $producto->codigo_barras ?: 'S/C',
            'nombre' => $producto->nombre,
            'unidad' => $producto->unidadMedida?->abreviatura ?? 'UND',
            'cantidad' => $this->cantidadDespacho,
            'costo_unitario' => (float) ($producto->costo_promedio ?? 0.0),
            'stock_disponible' => (float) $stockOrigen,
        ];

        $this->reset(['productoSeleccionadoId', 'busquedaProducto']);
        $this->cantidadDespacho = 1.0;
    }

    public function eliminarItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function despacharTraslado(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('inventario.trasladar'))) {
            $this->dispatch('alerta', ['tipo' => 'error', 'mensaje' => 'No posee autorización (inventario.trasladar) para despachar traslados.']);
            return;
        }

        $this->validate([
            'depositoOrigenId' => 'required|exists:depositos,id',
            'depositoDestinoId' => 'required|exists:depositos,id|different:depositoOrigenId',
            'items' => 'required|array|min:1',
            'motivo' => 'nullable|string|max:300',
        ], [
            'depositoDestinoId.different' => 'El depósito de destino no puede ser idéntico al depósito de origen.',
            'items.min' => 'Debe agregar al menos un producto a transferir.',
        ]);

        try {
            // 1. Validar período fiscal abierto
            ServicioPeriodoFiscal::validarFechaAbierta(now());

            $traslado = DB::transaction(function () use ($usuario) {
                // Generar correlativo de guía
                $correlativoGuia = 'TRF-' . now()->format('Ymd') . '-' . str_pad((string) (TrasladoMercancia::count() + 1), 4, '0', STR_PAD_LEFT);

                // Crear cabecera de traslado
                $traslado = TrasladoMercancia::create([
                    'numero_guia' => $correlativoGuia,
                    'deposito_origen_id' => $this->depositoOrigenId,
                    'deposito_destino_id' => $this->depositoDestinoId,
                    'estado' => 'EN_TRANSITO',
                    'fecha_despacho' => now(),
                    'usuario_despacho_id' => $usuario->id,
                    'motivo' => trim($this->motivo) ?: 'Traslado interno de mercancía entre depósitos',
                ]);

                $depOrigen = Deposito::find($this->depositoOrigenId);
                $depDestino = Deposito::find($this->depositoDestinoId);

                // Generar movimiento de salida en Kárdex
                $corrMov = CorrelativoFiscal::obtenerSiguienteCorrelativo('MOVIMIENTO_INVENTARIO');
                $movimiento = MovimientoInventario::create([
                    'correlativo' => $corrMov['numero_documento'],
                    'tipo_movimiento' => 'SALIDA',
                    'deposito_id' => $this->depositoOrigenId,
                    'deposito_origen_id' => $this->depositoOrigenId,
                    'deposito_destino_id' => $this->depositoDestinoId,
                    'documento_tipo' => 'TRASLADO',
                    'documento_id' => $traslado->id,
                    'motivo' => "Despacho por Traslado Guía #{$traslado->numero_guia} hacia '{$depDestino->nombre}'",
                    'fecha' => now(),
                    'usuario_id' => $usuario->id,
                ]);

                foreach ($this->items as $item) {
                    $producto = Producto::lockForUpdate()->findOrFail($item['producto_id']);
                    $cantidad = (float) $item['cantidad'];

                    // Bloqueo pesimista del inventario en origen
                    $stockOrigen = InventarioDeposito::where('producto_id', $producto->id)
                        ->where('deposito_id', $this->depositoOrigenId)
                        ->lockForUpdate()
                        ->first();

                    if (!$stockOrigen || $stockOrigen->cantidad_disponible < $cantidad) {
                        $disponible = $stockOrigen ? $stockOrigen->cantidad_disponible : 0.0;
                        throw new Exception("Stock insuficiente en origen para '{$producto->nombre}'. Disponible: {$disponible}, Requerido: {$cantidad}");
                    }

                    // Descontar de existencias en origen
                    $stockOrigen->cantidad_disponible = round($stockOrigen->cantidad_disponible - $cantidad, 4);
                    $stockOrigen->save();

                    // Registrar detalle del traslado
                    DetalleTrasladoMercancia::create([
                        'traslado_mercancia_id' => $traslado->id,
                        'producto_id' => $producto->id,
                        'cantidad_despachada' => $cantidad,
                        'cantidad_recibida' => 0.0,
                        'costo_unitario' => (float) $producto->costo_promedio,
                    ]);

                    // Detalle del movimiento en Kárdex
                    DetalleMovimientoInventario::create([
                        'movimiento_inventario_id' => $movimiento->id,
                        'producto_id' => $producto->id,
                        'unidad_medida_id' => $producto->unidad_medida_id,
                        'cantidad' => $cantidad,
                        'cantidad_base' => $cantidad,
                        'costo_unitario' => (float) $producto->costo_promedio,
                        'subtotal_costo' => round((float) $producto->costo_promedio * $cantidad, 4),
                    ]);
                }

                // Bitácora
                BitacoraAuditoria::registrar(
                    'INVENTARIO',
                    'DESPACHO_TRASLADO',
                    'traslados_mercancia',
                    $traslado->id,
                    "Despachado traslado #{$traslado->numero_guia} con " . count($this->items) . " ítems",
                    null,
                    ['guia' => $traslado->numero_guia, 'origen_id' => $this->depositoOrigenId, 'destino_id' => $this->depositoDestinoId],
                    $usuario->id
                );

                return $traslado;
            });

            $this->cerrarModalCrear();
            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "¡Traslado #{$traslado->numero_guia} despachado exitosamente! Mercancía en tránsito.",
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al despachar el traslado: ' . $e->getMessage(),
            ]);
        }
    }

    public function abrirModalRecepcion(int $trasladoId): void
    {
        $traslado = TrasladoMercancia::with(['detalles.producto.unidadMedida', 'depositoOrigen', 'depositoDestino'])->findOrFail($trasladoId);

        if ($traslado->estado !== 'EN_TRANSITO') {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => "El traslado #{$traslado->numero_guia} no se encuentra en estado 'EN_TRANSITO' (Estado actual: {$traslado->estado}).",
            ]);
            return;
        }

        $this->trasladoParaRecibirId = $traslado->id;
        $this->observacionesRecepcion = '';
        $this->cantidadesRecibidas = [];

        foreach ($traslado->detalles as $det) {
            $this->cantidadesRecibidas[$det->id] = (float) $det->cantidad_despachada;
        }

        $this->mostrarModalRecepcion = true;
    }

    public function cerrarModalRecepcion(): void
    {
        $this->mostrarModalRecepcion = false;
        $this->trasladoParaRecibirId = null;
        $this->cantidadesRecibidas = [];
        $this->observacionesRecepcion = '';
    }

    public function confirmarRecepcion(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('inventario.trasladar') && !$usuario->tienePermiso('inventario.revisar'))) {
            $this->dispatch('alerta', ['tipo' => 'error', 'mensaje' => 'No posee autorización para confirmar recepción de mercancía.']);
            return;
        }

        try {
            // Validar período fiscal abierto
            ServicioPeriodoFiscal::validarFechaAbierta(now());

            DB::transaction(function () use ($usuario) {
                // Bloqueo pesimista del traslado para evitar recepciones concurrentes/duplicadas
                $traslado = TrasladoMercancia::with('detalles.producto')->lockForUpdate()->findOrFail($this->trasladoParaRecibirId);

                if ($traslado->estado !== 'EN_TRANSITO') {
                    throw new Exception("El traslado ya fue procesado o no se encuentra en estado 'EN_TRANSITO'.");
                }

                $depOrigen = Deposito::find($traslado->deposito_origen_id);
                $depDestino = Deposito::find($traslado->deposito_destino_id);

                // Generar movimiento de entrada en Kárdex en depósito destino
                $corrMov = CorrelativoFiscal::obtenerSiguienteCorrelativo('MOVIMIENTO_INVENTARIO');
                $movimiento = MovimientoInventario::create([
                    'correlativo' => $corrMov['numero_documento'],
                    'tipo_movimiento' => 'ENTRADA',
                    'deposito_id' => $traslado->deposito_destino_id,
                    'deposito_origen_id' => $traslado->deposito_origen_id,
                    'deposito_destino_id' => $traslado->deposito_destino_id,
                    'documento_tipo' => 'TRASLADO',
                    'documento_id' => $traslado->id,
                    'motivo' => "Recepción por Traslado Guía #{$traslado->numero_guia} proveniente de '{$depOrigen->nombre}'",
                    'fecha' => now(),
                    'usuario_id' => $usuario->id,
                ]);

                $hayDiscrepancia = false;

                foreach ($traslado->detalles as $det) {
                    $cantRecibida = (float) ($this->cantidadesRecibidas[$det->id] ?? $det->cantidad_despachada);
                    if ($cantRecibida < 0) {
                        $cantRecibida = 0.0;
                    }

                    if (abs($cantRecibida - (float) $det->cantidad_despachada) > 0.0001) {
                        $hayDiscrepancia = true;
                    }

                    $det->update(['cantidad_recibida' => $cantRecibida]);

                    if ($cantRecibida > 0) {
                        // Incrementar inventario en depósito destino
                        $stockDestino = InventarioDeposito::obtenerOCrear($det->producto_id, $traslado->deposito_destino_id);
                        $stockDestino->cantidad_disponible = round($stockDestino->cantidad_disponible + $cantRecibida, 4);
                        $stockDestino->save();

                        // Detalle del movimiento Kárdex
                        DetalleMovimientoInventario::create([
                            'movimiento_inventario_id' => $movimiento->id,
                            'producto_id' => $det->producto_id,
                            'unidad_medida_id' => $det->producto->unidad_medida_id,
                            'cantidad' => $cantRecibida,
                            'cantidad_base' => $cantRecibida,
                            'costo_unitario' => (float) $det->costo_unitario,
                            'subtotal_costo' => round((float) $det->costo_unitario * $cantRecibida, 4),
                        ]);
                    }
                }

                $estadoFinal = $hayDiscrepancia ? 'DISCREPANCIA' : 'RECIBIDO';

                $traslado->update([
                    'estado' => $estadoFinal,
                    'fecha_recepcion' => now(),
                    'usuario_recepcion_id' => $usuario->id,
                    'observaciones_recepcion' => trim($this->observacionesRecepcion) ?: null,
                ]);

                // Bitácora
                BitacoraAuditoria::registrar(
                    'INVENTARIO',
                    'RECEPCION_TRASLADO',
                    'traslados_mercancia',
                    $traslado->id,
                    "Recepción de traslado #{$traslado->numero_guia} (Estado: {$estadoFinal})",
                    ['estado' => 'EN_TRANSITO'],
                    ['estado' => $estadoFinal, 'receptor_id' => $usuario->id],
                    $usuario->id
                );
            });

            $this->cerrarModalRecepcion();
            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => '¡Mercancía recibida y registrada en el inventario de destino con éxito!',
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al confirmar la recepción: ' . $e->getMessage(),
            ]);
        }
    }

    public function anularTraslado(int $trasladoId): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('inventario.trasladar'))) {
            $this->dispatch('alerta', ['tipo' => 'error', 'mensaje' => 'No posee autorización para anular traslados.']);
            return;
        }

        try {
            ServicioPeriodoFiscal::validarFechaAbierta(now());

            DB::transaction(function () use ($trasladoId, $usuario) {
                $traslado = TrasladoMercancia::with('detalles.producto')->lockForUpdate()->findOrFail($trasladoId);

                if ($traslado->estado !== 'EN_TRANSITO') {
                    throw new Exception("Solo se pueden anular traslados que se encuentren en estado 'EN_TRANSITO'.");
                }

                // Generar movimiento de reintegro en Kárdex en depósito origen
                $corrMov = CorrelativoFiscal::obtenerSiguienteCorrelativo('MOVIMIENTO_INVENTARIO');
                $movimiento = MovimientoInventario::create([
                    'correlativo' => $corrMov['numero_documento'],
                    'tipo_movimiento' => 'ENTRADA',
                    'deposito_id' => $traslado->deposito_origen_id,
                    'deposito_origen_id' => null,
                    'deposito_destino_id' => $traslado->deposito_origen_id,
                    'documento_tipo' => 'ANULACION_TRASLADO',
                    'documento_id' => $traslado->id,
                    'motivo' => "Reversión por Anulación de Traslado Guía #{$traslado->numero_guia}",
                    'fecha' => now(),
                    'usuario_id' => $usuario->id,
                ]);

                foreach ($traslado->detalles as $det) {
                    $cant = (float) $det->cantidad_despachada;

                    // Reintegrar al inventario del depósito origen
                    $stockOrigen = InventarioDeposito::obtenerOCrear($det->producto_id, $traslado->deposito_origen_id);
                    $stockOrigen->cantidad_disponible = round($stockOrigen->cantidad_disponible + $cant, 4);
                    $stockOrigen->save();

                    DetalleMovimientoInventario::create([
                        'movimiento_inventario_id' => $movimiento->id,
                        'producto_id' => $det->producto_id,
                        'unidad_medida_id' => $det->producto->unidad_medida_id,
                        'cantidad' => $cant,
                        'cantidad_base' => $cant,
                        'costo_unitario' => (float) $det->costo_unitario,
                        'subtotal_costo' => round((float) $det->costo_unitario * $cant, 4),
                    ]);
                }

                $traslado->update([
                    'estado' => 'ANULADO',
                    'observaciones_recepcion' => 'Anulado por: ' . $usuario->nombre,
                ]);

                BitacoraAuditoria::registrar(
                    'INVENTARIO',
                    'ANULACION_TRASLADO',
                    'traslados_mercancia',
                    $traslado->id,
                    "Anulación de traslado #{$traslado->numero_guia} y reintegro a stock origen",
                    ['estado' => 'EN_TRANSITO'],
                    ['estado' => 'ANULADO'],
                    $usuario->id
                );
            });

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => 'Traslado anulado exitosamente. La mercancía fue reintegrada al depósito de origen.',
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al anular el traslado: ' . $e->getMessage(),
            ]);
        }
    }

    public function verDetalle(int $id): void
    {
        $this->trasladoSeleccionadoId = $id;
        $this->mostrarModalDetalle = true;
    }

    public function cerrarModalDetalle(): void
    {
        $this->mostrarModalDetalle = false;
        $this->trasladoSeleccionadoId = null;
    }

    public function render()
    {
        $query = TrasladoMercancia::with([
            'depositoOrigen:id,nombre',
            'depositoDestino:id,nombre',
            'usuarioDespacho:id,nombre',
            'usuarioRecepcion:id,nombre',
            'detalles.producto:id,nombre,codigo_interno',
        ])->orderByDesc('id');

        if (trim($this->busqueda) !== '') {
            $term = trim($this->busqueda);
            $query->where(function ($q) use ($term) {
                $q->whereLike('numero_guia', "%{$term}%", caseSensitive: false)
                  ->orWhereLike('motivo', "%{$term}%", caseSensitive: false)
                  ->orWhereHas('depositoOrigen', fn($d) => $d->whereLike('nombre', "%{$term}%", caseSensitive: false))
                  ->orWhereHas('depositoDestino', fn($d) => $d->whereLike('nombre', "%{$term}%", caseSensitive: false));
            });
        }

        if ($this->estadoFiltro !== '') {
            $query->where('estado', $this->estadoFiltro);
        }

        if ($this->depositoOrigenFiltro) {
            $query->where('deposito_origen_id', $this->depositoOrigenFiltro);
        }

        if ($this->depositoDestinoFiltro) {
            $query->where('deposito_destino_id', $this->depositoDestinoFiltro);
        }

        $traslados = $query->paginate(12);

        $depositosDisponibles = Deposito::where('activo', true)->orderBy('nombre')->get();

        // Productos para selector predictivo
        $productosBuscados = collect();
        if (trim($this->busquedaProducto) !== '') {
            $termProd = trim($this->busquedaProducto);
            $productosBuscados = Producto::where('activo', true)
                ->where(function ($q) use ($termProd) {
                    $q->whereLike('nombre', "%{$termProd}%", caseSensitive: false)
                      ->orWhereLike('codigo_interno', "%{$termProd}%", caseSensitive: false)
                      ->orWhereLike('codigo_barras', "%{$termProd}%", caseSensitive: false);
                })
                ->limit(10)
                ->get();
        }

        $trasladoSeleccionado = $this->trasladoSeleccionadoId
            ? TrasladoMercancia::with(['detalles.producto.unidadMedida', 'depositoOrigen', 'depositoDestino', 'usuarioDespacho', 'usuarioRecepcion'])->find($this->trasladoSeleccionadoId)
            : null;

        $trasladoParaRecibir = $this->trasladoParaRecibirId
            ? TrasladoMercancia::with(['detalles.producto.unidadMedida', 'depositoOrigen', 'depositoDestino'])->find($this->trasladoParaRecibirId)
            : null;

        return view('livewire.admin.gestion-traslados', [
            'traslados' => $traslados,
            'depositosDisponibles' => $depositosDisponibles,
            'productosBuscados' => $productosBuscados,
            'trasladoSeleccionado' => $trasladoSeleccionado,
            'trasladoParaRecibir' => $trasladoParaRecibir,
        ]);
    }
}
