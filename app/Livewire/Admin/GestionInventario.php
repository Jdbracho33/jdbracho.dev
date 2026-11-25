<?php

namespace App\Livewire\Admin;

use App\Models\BitacoraAuditoria;
use App\Models\CorrelativoFiscal;
use App\Models\Deposito;
use App\Models\DetalleMovimientoInventario;
use App\Models\InventarioDeposito;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class GestionInventario extends Component
{
    use WithPagination;

    public string $pestanaActiva = 'existencias'; // 'existencias', 'kardex', 'auditoria'

    public string $busqueda = '';
    public int $depositoSeleccionadoId = 1;

    // Propiedades para Kárdex Cronológico
    public ?int $kardexProductoId = null;
    public ?int $kardexDepositoId = null;
    public string $busquedaProductoKardex = '';
    public string $kardexFechaInicio = '';
    public string $kardexFechaFin = '';

    // Propiedades para Conteo Físico / Auditoría
    public int $auditoriaDepositoId = 1;
    public array $conteosFisicos = []; // [producto_id => float]
    public string $motivoAuditoria = 'Ajuste general por toma física de inventario';

    // Modal de Movimiento de Inventario
    public bool $mostrarModalMovimiento = false;
    public string $tipoMovimiento = 'ENTRADA'; // ENTRADA, SALIDA, TRASLADO, AJUSTE
    public ?int $productoIdMovimiento = null;
    public string $busquedaProductoMovimiento = '';
    public float $cantidadMovimiento = 1.0;
    public int $depositoDestinoId = 2;
    public string $motivoMovimiento = 'Ajuste manual de inventario';

    // Calculadora para sumar mercancía existente
    public bool $mostrarCalculadoraStock = false;
    #[Locked]
    public ?int $productoStockId = null;
    public ?string $productoStockNombre = '';
    public ?string $productoStockCodigo = '';
    #[Locked]
    public ?string $productoStockUnidad = 'UND';
    public int $depositoStockId = 1;
    public float $stockActualExistente = 0.0;
    public float $cantidadLlegada = 0.0;
    public float $bultosEmpaque = 0.0;
    public float $unidadesPorBulto = 0.0;
    public string $motivoSumaStock = 'Ingreso de mercancía / Reposición de stock';

    // Modal de Glosario / ¿Para qué sirve? (Lupa)
    public bool $mostrarModalGlosario = false;
    public string $terminoGlosario = 'todos';

    // Modal Multisucursal: Existencias en Red de Sucursales
    public bool $mostrarModalStockMultisucursal = false;
    #[Locked]
    public ?int $productoMultisucursalId = null;

    public function consultarStockMultisucursal(int $productoId): void
    {
        $this->productoMultisucursalId = $productoId;
        $this->mostrarModalStockMultisucursal = true;
    }

    public function cerrarModalStockMultisucursal(): void
    {
        $this->mostrarModalStockMultisucursal = false;
        $this->productoMultisucursalId = null;
    }

    public function getProductoMultisucursalProperty(): ?Producto
    {
        if (!$this->productoMultisucursalId) {
            return null;
        }
        return Producto::with(['unidadMedida', 'categoria', 'existencias.deposito'])->find($this->productoMultisucursalId);
    }

    public function abrirGlosario(?string $termino = 'todos'): void
    {
        $this->terminoGlosario = $termino ?: 'todos';
        $this->mostrarModalGlosario = true;
    }

    public function cerrarGlosario(): void
    {
        $this->mostrarModalGlosario = false;
    }

    public function abrirCalculadoraStock(int $productoId): void
    {
        $p = Producto::with(['unidadMedida', 'existencias'])->findOrFail($productoId);
        $this->productoStockId = $p->id;
        $this->productoStockNombre = $p->nombre;
        $this->productoStockCodigo = $p->codigo_interno;
        $this->productoStockUnidad = $p->unidadMedida->abreviatura ?? 'UND';
        $this->depositoStockId = $this->depositoSeleccionadoId;

        $inventario = InventarioDeposito::where('producto_id', $p->id)
            ->where('deposito_id', $this->depositoStockId)
            ->first();

        $this->stockActualExistente = (float) ($inventario?->cantidad_disponible ?? 0);
        $this->cantidadLlegada = 0.0;
        $this->bultosEmpaque = 0.0;
        $this->unidadesPorBulto = (float) ($p->unidades_por_caja ?: 1.0);
        $this->motivoSumaStock = 'Ingreso de mercancía / Reposición de stock';
        $this->mostrarCalculadoraStock = true;
    }

    public function updatedDepositoStockId(): void
    {
        if ($this->productoStockId) {
            $inventario = InventarioDeposito::where('producto_id', $this->productoStockId)
                ->where('deposito_id', $this->depositoStockId)
                ->first();
            $this->stockActualExistente = (float) ($inventario?->cantidad_disponible ?? 0);
        }
    }

    public function sumarBultosACantidad(): void
    {
        $bultos = max(0, (float) $this->bultosEmpaque);
        $unids = max(0, (float) $this->unidadesPorBulto);
        $totalEmpaque = $bultos * $unids;
        if ($totalEmpaque > 0) {
            $this->cantidadLlegada += $totalEmpaque;
            $this->bultosEmpaque = 0;
            $this->unidadesPorBulto = 0;
            $this->dispatch('alerta', [
                'tipo' => 'info',
                'mensaje' => "Calculado: {$bultos} cajas/bultos × {$unids} = +{$totalEmpaque} {$this->productoStockUnidad} añadidas a la suma.",
            ]);
        }
    }

    public function agregarRapidoCantidad(float $monto): void
    {
        $this->cantidadLlegada += $monto;
    }

    public function limpiarCantidadLlegada(): void
    {
        $this->cantidadLlegada = 0;
    }

    public function procesarSumaStock(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('inventario.modificar') && !$usuario->tienePermiso('inventario.ajustar'))) {
            abort(403, 'No posee autorización para modificar existencias de inventario.');
        }

        if (!$this->productoStockId) return;

        $this->validate([
            'cantidadLlegada' => 'required|numeric|min:0.01',
            'depositoStockId' => 'required|exists:depositos,id',
        ], [
            'cantidadLlegada.min' => 'Ingrese una cantidad que llegó mayor a 0 para sumar al inventario.',
        ]);

        DB::transaction(function () {
            $producto = Producto::with('unidadMedida')->lockForUpdate()->findOrFail($this->productoStockId);
            $cantidadSumar = (float) $this->cantidadLlegada;

            $inventario = InventarioDeposito::obtenerOCrear($producto->id, (int) $this->depositoStockId);

            $stockAnterior = (float) $inventario->cantidad_disponible;
            $inventario->increment('cantidad_disponible', $cantidadSumar);
            $stockNuevo = $stockAnterior + $cantidadSumar;

            // Registrar movimiento de inventario / kárdex de forma atómica
            $datosCorr = CorrelativoFiscal::obtenerSiguienteCorrelativo('MOVIMIENTO_INVENTARIO');
            $correlativo = $datosCorr['numero_documento'];

            $mov = MovimientoInventario::create([
                'correlativo' => $correlativo,
                'tipo_movimiento' => 'ENTRADA',
                'deposito_origen_id' => $this->depositoStockId,
                'deposito_destino_id' => null,
                'documento_tipo' => 'REPOSICION_CALCULADORA',
                'motivo' => $this->motivoSumaStock . " (Existente: {$stockAnterior} + Llegó: {$cantidadSumar} = Total: {$stockNuevo})",
                'fecha' => now(),
                'usuario_id' => Auth::id(),
            ]);

            DetalleMovimientoInventario::create([
                'movimiento_inventario_id' => $mov->id,
                'producto_id' => $producto->id,
                'unidad_medida_id' => $producto->unidad_medida_id,
                'cantidad' => $cantidadSumar,
                'cantidad_base' => $cantidadSumar,
                'costo_unitario' => $producto->costo_promedio,
                'subtotal_costo' => round($producto->costo_promedio * $cantidadSumar, 4),
            ]);

            BitacoraAuditoria::create([
                'usuario_id' => Auth::id(),
                'modulo' => 'INVENTARIO',
                'accion' => 'ENTRADA',
                'tabla' => 'inventario_depositos',
                'registro_id' => $producto->id,
                'datos_nuevos' => [
                    'producto' => $producto->nombre,
                    'stock_anterior' => $stockAnterior,
                    'cantidad_sumada' => $cantidadSumar,
                    'stock_resultante' => $stockNuevo,
                ],
                'direccion_ip' => request()->ip(),
                'agente_usuario' => request()->userAgent(),
            ]);

            $this->mostrarCalculadoraStock = false;
            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "¡Inventario actualizado! Stock anterior: {$stockAnterior} + Llegaron: {$cantidadSumar} = Nuevo Total: {$stockNuevo} {$producto->unidadMedida->abreviatura}.",
            ]);
        });
    }

    public function mount(): void
    {
        if (!Auth::user()->tieneRol('Administrador') && !Auth::user()->tienePermiso('inventario.revisar')) {
            $this->redirectRoute('pos', navigate: true);
        }

        $depPrincipal = Deposito::where('es_principal', true)->first() ?? Deposito::first();
        if ($depPrincipal) {
            $this->depositoSeleccionadoId = $depPrincipal->id;
        }

        $primerProd = Producto::first();
        if ($primerProd) {
            $this->productoIdMovimiento = $primerProd->id;
        }

        $depSec = Deposito::where('id', '!=', $this->depositoSeleccionadoId)->first();
        if ($depSec) {
            $this->depositoDestinoId = $depSec->id;
        }
    }

    public function abrirModalMovimiento(): void
    {
        $this->cantidadMovimiento = 10.0;
        $this->motivoMovimiento = 'Ajuste de inventario verificado en físico';
        $this->mostrarModalMovimiento = true;
    }

    public function procesarMovimiento(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('inventario.modificar') && !$usuario->tienePermiso('inventario.ajustar'))) {
            abort(403, 'No posee autorización para realizar movimientos de inventario.');
        }

        $this->validate([
            'productoIdMovimiento' => 'required|exists:productos,id',
            'cantidadMovimiento' => 'required|numeric|min:0.01',
            'motivoMovimiento' => 'required|min:3',
        ]);

        try {
            DB::transaction(function () {
                $producto = Producto::with('unidadMedida')->lockForUpdate()->findOrFail($this->productoIdMovimiento);
                $cantidad = (float) $this->cantidadMovimiento;

                $stockOrigen = InventarioDeposito::obtenerOCrear($producto->id, (int) $this->depositoSeleccionadoId);

                if (in_array($this->tipoMovimiento, ['SALIDA', 'TRASLADO'])) {
                    if ($stockOrigen->cantidad_disponible < $cantidad) {
                        throw new Exception("Stock insuficiente en depósito origen. Disponible: {$stockOrigen->cantidad_disponible}");
                    }
                }

                // Registrar Movimiento de Cabecera con correlativo único atómico
                $datosCorr = CorrelativoFiscal::obtenerSiguienteCorrelativo('MOVIMIENTO_INVENTARIO');
                $correlativo = $datosCorr['numero_documento'];

                $mov = MovimientoInventario::create([
                'correlativo' => $correlativo,
                'tipo_movimiento' => $this->tipoMovimiento,
                'deposito_origen_id' => $this->depositoSeleccionadoId,
                'deposito_destino_id' => $this->tipoMovimiento === 'TRASLADO' ? $this->depositoDestinoId : null,
                'documento_tipo' => 'AJUSTE_MANUAL',
                'motivo' => $this->motivoMovimiento,
                'fecha' => now(),
                'usuario_id' => Auth::id(),
            ]);

            DetalleMovimientoInventario::create([
                'movimiento_inventario_id' => $mov->id,
                'producto_id' => $producto->id,
                'unidad_medida_id' => $producto->unidad_medida_id,
                'cantidad' => $cantidad,
                'cantidad_base' => $cantidad,
                'costo_unitario' => $producto->costo_promedio,
                'subtotal_costo' => round($producto->costo_promedio * $cantidad, 4),
            ]);

            // Aplicar cambios en inventario físico
            if ($this->tipoMovimiento === 'ENTRADA') {
                $stockOrigen->increment('cantidad_disponible', $cantidad);
            } elseif ($this->tipoMovimiento === 'SALIDA') {
                $stockOrigen->decrement('cantidad_disponible', $cantidad);
            } elseif ($this->tipoMovimiento === 'TRASLADO') {
                $stockOrigen->decrement('cantidad_disponible', $cantidad);

                $stockDestino = InventarioDeposito::obtenerOCrear($producto->id, (int) $this->depositoDestinoId);
                $stockDestino->increment('cantidad_disponible', $cantidad);
            } elseif ($this->tipoMovimiento === 'AJUSTE') {
                $stockOrigen->update(['cantidad_disponible' => $cantidad]);
            }

            BitacoraAuditoria::create([
                'usuario_id' => Auth::id(),
                'modulo' => 'INVENTARIO',
                'accion' => $this->tipoMovimiento,
                'tabla' => 'inventario_depositos',
                'registro_id' => $producto->id,
                'datos_nuevos' => [
                    'producto' => $producto->nombre,
                    'tipo' => $this->tipoMovimiento,
                    'cantidad' => $cantidad,
                    'motivo' => $this->motivoMovimiento,
                ],
                'direccion_ip' => request()->ip(),
                'agente_usuario' => request()->userAgent(),
            ]);

            $this->mostrarModalMovimiento = false;
            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Movimiento de {$this->tipoMovimiento} ({$cantidad} {$producto->unidadMedida->abreviatura}) procesado exitosamente.",
            ]);
        });
        } catch (\Throwable $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => $e->getMessage(),
            ]);
        }
    }

    public function cambiarPestana(string $pestana): void
    {
        $this->pestanaActiva = in_array($pestana, ['existencias', 'kardex', 'auditoria']) ? $pestana : 'existencias';
        $this->resetPage();
    }

    public function getMovimientosKardexProperty()
    {
        if ($this->pestanaActiva !== 'kardex') {
            return collect();
        }

        $query = DetalleMovimientoInventario::with([
            'movimientoInventario.usuario',
            'movimientoInventario.origen',
            'movimientoInventario.destino',
            'producto.unidadMedida'
        ])->whereHas('movimientoInventario');

        if ($this->kardexProductoId) {
            $query->where('producto_id', $this->kardexProductoId);
        }

        if ($this->kardexDepositoId) {
            $depId = $this->kardexDepositoId;
            $query->whereHas('movimientoInventario', function ($q) use ($depId) {
                $q->where('deposito_origen_id', $depId)
                  ->orWhere('deposito_destino_id', $depId);
            });
        }

        if (!empty($this->kardexFechaInicio)) {
            $query->whereHas('movimientoInventario', function ($q) {
                $q->whereDate('fecha', '>=', $this->kardexFechaInicio);
            });
        }

        if (!empty($this->kardexFechaFin)) {
            $query->whereHas('movimientoInventario', function ($q) {
                $q->whereDate('fecha', '<=', $this->kardexFechaFin);
            });
        }

        return $query->latest('id')->paginate(15);
    }

    public function getProductosAuditoriaProperty()
    {
        return InventarioDeposito::select(['id', 'deposito_id', 'producto_id', 'cantidad_disponible'])
            ->with([
                'producto:id,nombre,codigo_interno,codigo_barras,categoria_id,unidad_medida_id',
                'producto.unidadMedida:id,nombre,abreviatura',
                'producto.categoria:id,nombre',
            ])
            ->where('deposito_id', $this->auditoriaDepositoId)
            ->get();
    }

    public function procesarAjusteAuditoria(): void
    {
        if (empty($this->conteosFisicos)) {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => 'No ha ingresado ningún conteo físico para conciliar.',
            ]);
            return;
        }

        DB::transaction(function () {
            $ajustesRealizados = 0;

            foreach ($this->conteosFisicos as $productoId => $conteoFisico) {
                if (!is_numeric($conteoFisico) || $conteoFisico < 0) {
                    continue;
                }

                $producto = Producto::lockForUpdate()->find($productoId);
                if (!$producto) {
                    continue;
                }

                $stockItem = InventarioDeposito::obtenerOCrear($producto->id, $this->auditoriaDepositoId);
                $stockSistema = (float) $stockItem->cantidad_disponible;
                $conteoFisicoFloat = round((float) $conteoFisico, 4);
                $diferencia = round($conteoFisicoFloat - $stockSistema, 4);

                if (abs($diferencia) < 0.0001) {
                    continue; // Coincide exactamente, no requiere ajuste
                }

                $tipoMov = ($diferencia > 0) ? 'ENTRADA' : 'SALIDA';
                $cantAjuste = abs($diferencia);

                do {
                    $correlativo = 'AUD-' . strtoupper(\Illuminate\Support\Str::random(8));
                } while (MovimientoInventario::where('correlativo', $correlativo)->exists());

                $mov = MovimientoInventario::create([
                    'correlativo' => $correlativo,
                    'tipo_movimiento' => 'AJUSTE',
                    'deposito_origen_id' => ($tipoMov === 'SALIDA') ? $this->auditoriaDepositoId : null,
                    'deposito_destino_id' => ($tipoMov === 'ENTRADA') ? $this->auditoriaDepositoId : null,
                    'documento_tipo' => 'CONTEO_FISICO',
                    'motivo' => "Ajuste Auditoría: {$this->motivoAuditoria} (Dif: {$diferencia})",
                    'fecha' => now(),
                    'usuario_id' => Auth::id(),
                ]);

                DetalleMovimientoInventario::create([
                    'movimiento_inventario_id' => $mov->id,
                    'producto_id' => $producto->id,
                    'unidad_medida_id' => $producto->unidad_medida_id,
                    'cantidad' => $cantAjuste,
                    'cantidad_base' => $cantAjuste,
                    'costo_unitario' => $producto->costo_promedio,
                    'subtotal_costo' => round($producto->costo_promedio * $cantAjuste, 4),
                ]);

                // Actualizar stock exactamente al conteo físico
                $stockItem->update(['cantidad_disponible' => $conteoFisicoFloat]);

                BitacoraAuditoria::create([
                    'usuario_id' => Auth::id(),
                    'modulo' => 'INVENTARIO',
                    'accion' => 'AJUSTE_AUDITORIA_FISICA',
                    'tabla' => 'inventario_depositos',
                    'registro_id' => $producto->id,
                    'datos_nuevos' => [
                        'producto' => $producto->nombre,
                        'deposito_id' => $this->auditoriaDepositoId,
                        'stock_anterior' => $stockSistema,
                        'conteo_fisico' => $conteoFisicoFloat,
                        'diferencia' => $diferencia,
                    ],
                    'direccion_ip' => request()->ip() ?? '127.0.0.1',
                    'agente_usuario' => request()->userAgent() ?? 'CLI/System',
                ]);

                $ajustesRealizados++;
            }

            $this->conteosFisicos = [];

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Auditoría completada. Se aplicaron ajustes automáticos a {$ajustesRealizados} producto(s).",
            ]);
        });
    }

    public function render()
    {
        $query = InventarioDeposito::with([
                'producto:id,nombre,codigo_interno,categoria_id,unidad_medida_id,precio_venta_base,costo_promedio',
                'producto.categoria:id,nombre',
                'producto.unidadMedida:id,nombre,abreviatura',
                'deposito:id,nombre',
            ])
            ->where('deposito_id', $this->depositoSeleccionadoId);

        if (trim($this->busqueda) !== '') {
            $query->whereHas('producto', function ($q) {
                $q->whereLike('nombre', '%' . $this->busqueda . '%', caseSensitive: false)
                  ->orWhereLike('codigo_interno', '%' . $this->busqueda . '%', caseSensitive: false);
            });
        }

        // Búsqueda reactiva acotada para Kárdex
        $queryKardex = Producto::select(['id', 'nombre', 'codigo_interno', 'codigo_barras', 'activo'])
            ->where('activo', true);

        if (trim($this->busquedaProductoKardex) !== '') {
            $termK = trim($this->busquedaProductoKardex);
            $queryKardex->where(function ($sub) use ($termK) {
                $sub->whereLike('nombre', '%' . $termK . '%', caseSensitive: false)
                    ->orWhereLike('codigo_interno', '%' . $termK . '%', caseSensitive: false)
                    ->orWhereLike('codigo_barras', '%' . $termK . '%', caseSensitive: false);
            });
        }

        $productosKardex = $queryKardex->orderBy('nombre')->limit(50)->get();
        if ($this->kardexProductoId && !$productosKardex->contains('id', (int) $this->kardexProductoId)) {
            $pExtra = Producto::select(['id', 'nombre', 'codigo_interno', 'codigo_barras', 'activo'])->find($this->kardexProductoId);
            if ($pExtra) {
                $productosKardex->push($pExtra);
            }
        }

        // Búsqueda reactiva acotada para Traslados y Movimientos
        $queryMov = Producto::select(['id', 'nombre', 'codigo_interno', 'codigo_barras', 'activo'])
            ->where('activo', true);

        if (trim($this->busquedaProductoMovimiento) !== '') {
            $termM = trim($this->busquedaProductoMovimiento);
            $queryMov->where(function ($sub) use ($termM) {
                $sub->whereLike('nombre', '%' . $termM . '%', caseSensitive: false)
                    ->orWhereLike('codigo_interno', '%' . $termM . '%', caseSensitive: false)
                    ->orWhereLike('codigo_barras', '%' . $termM . '%', caseSensitive: false);
            });
        }

        $productosMovimiento = $queryMov->orderBy('nombre')->limit(50)->get();
        if ($this->productoIdMovimiento && !$productosMovimiento->contains('id', (int) $this->productoIdMovimiento)) {
            $pExtra = Producto::select(['id', 'nombre', 'codigo_interno', 'codigo_barras', 'activo'])->find($this->productoIdMovimiento);
            if ($pExtra) {
                $productosMovimiento->push($pExtra);
            }
        }

        return view('livewire.admin.gestion-inventario', [
            'existencias' => $query->paginate(10),
            'depositos' => Deposito::select(['id', 'nombre', 'codigo', 'es_principal', 'activo'])->where('activo', true)->orderBy('nombre')->get(),
            'todosProductos' => $productosKardex,
            'productosKardex' => $productosKardex,
            'productosMovimiento' => $productosMovimiento,
            'ultimosMovimientos' => MovimientoInventario::select([
                    'id', 'correlativo', 'tipo_movimiento', 'tipo_movimiento_id', 
                    'deposito_id', 'producto_id', 'deposito_origen_id', 'deposito_destino_id', 
                    'documento_tipo', 'documento_id', 'motivo', 'fecha', 'usuario_id'
                ])
                ->with([
                    'origen:id,nombre',
                    'destino:id,nombre',
                    'usuario:id,nombre,email',
                ])
                ->latest('fecha')
                ->take(8)
                ->get(),
            'movimientosKardex' => $this->movimientosKardex,
            'productosAuditoria' => $this->pestanaActiva === 'auditoria' ? $this->productosAuditoria : collect(),
        ]);
    }
}
