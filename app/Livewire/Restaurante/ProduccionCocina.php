<?php

namespace App\Livewire\Restaurante;

use App\Models\Categoria;
use App\Models\Deposito;
use App\Models\InventarioDeposito;
use App\Models\ProduccionCocina as ModeloProduccionCocina;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Models\Usuario;
use App\Services\ServicioRecetas;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class ProduccionCocina extends Component
{
    use WithPagination;

    // Navegación de pestañas: 'reportar', 'recetas', 'historial'
    public string $pestanaActiva = 'reportar';

    // 1. PESTAÑA: REPORTAR PRODUCCIÓN DE PLATILLOS
    public ?int $depositoId = null;
    public ?int $productoId = null;
    public float $porcionesProducidas = 1.0;
    public array $insumosReporte = [];
    public string $observaciones = '';
    public string $busquedaPlato = '';

    // 2. PESTAÑA: GESTIÓN DE RECETAS (CRUD)
    public bool $mostrarModalReceta = false;
    #[Locked]
    public ?int $recetaEdicionId = null;
    public string $receta_nombre = '';
    public string $receta_codigo_interno = '';
    public ?int $receta_categoria_id = null;
    public ?int $receta_unidad_id = null;
    public string $receta_unidad_receta = 'PLATO';
    public string $receta_estacion = 'COCINA';
    public float $receta_rendimiento = 1.0;
    public float $receta_precio_venta = 0.0;
    public array $receta_ingredientes = [];
    public string $busquedaInsumoReceta = '';

    // 3. PESTAÑA: HISTORIAL
    public string $busquedaHistorial = '';
    #[Locked]
    public ?int $detalleProduccionModalId = null;

    public function mount(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();

        $puedeAcceder = $usuario && (
            $usuario->esSuperAdmin()
            || $usuario->tieneRol('Administrador')
            || $usuario->tieneRol('Cocinero')
            || $usuario->tienePermiso('cocina.revisar')
            || $usuario->tienePermiso('cocina.reportar')
            || $usuario->tienePermiso('cocina.recetas')
            || $usuario->tienePermiso('restaurante.revisar')
        );

        if (!$puedeAcceder) {
            $this->redirectRoute('pos', navigate: true);
            return;
        }

        // Asignar depósito por defecto (asignado al usuario, principal o primero)
        $deposito = null;
        if ($usuario && $usuario->deposito_id) {
            $deposito = Deposito::find($usuario->deposito_id);
        }
        if (!$deposito) {
            $deposito = Deposito::where('es_principal', true)->first() ?? Deposito::first();
        }
        $this->depositoId = $deposito?->id;

        // Si existe la receta de Arroz con Mortadela, preseleccionarla para comodidad del cocinero
        $recetaDefault = Producto::where('tipo_producto', Producto::TIPO_RECETA)
            ->where('activo', true)
            ->first();

        if ($recetaDefault) {
            $this->seleccionarPlato($recetaDefault->id);
        }
    }

    public function cambiarPestana(string $pestana): void
    {
        $this->pestanaActiva = in_array($pestana, ['reportar', 'recetas', 'historial'], true) ? $pestana : 'reportar';
        $this->resetPage();
    }

    public function updatedDepositoId(): void
    {
        $this->recargarInsumos();
    }

    public function seleccionarPlato(int $platoId): void
    {
        $plato = Producto::with('receta.insumo')->find($platoId);
        if (!$plato || !$plato->esReceta()) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'El producto seleccionado no posee una receta configurada.',
            ]);
            return;
        }

        $this->productoId = $plato->id;
        $rendimiento = (float) ($plato->rendimiento_porciones > 0 ? $plato->rendimiento_porciones : 1.0);
        $this->porcionesProducidas = $rendimiento;

        $this->recargarInsumos();
    }

    public function updatedPorcionesProducidas(): void
    {
        $this->porcionesProducidas = max(0.1, (float) $this->porcionesProducidas);
        $this->recargarInsumos();
    }

    public function actualizarCantidadConsumida(int $index, mixed $valor): void
    {
        if (isset($this->insumosReporte[$index])) {
            $cant = max(0.0, (float) $valor);
            $this->insumosReporte[$index]['cantidad_consumida'] = $cant;
            $costoUnit = (float) ($this->insumosReporte[$index]['costo_unitario'] ?? 0.0);
            $this->insumosReporte[$index]['costo_subtotal'] = round($cant * $costoUnit, 4);
        }
    }

    private function recargarInsumos(): void
    {
        if (!$this->productoId) {
            $this->insumosReporte = [];
            return;
        }

        $plato = Producto::with('receta.insumo.unidadMedida')->find($this->productoId);
        if (!$plato) {
            $this->insumosReporte = [];
            return;
        }

        /** @var ServicioRecetas $servicio */
        $servicio = app(ServicioRecetas::class);
        $sugeridos = $servicio->calcularInsumosSugeridos($plato, (float) $this->porcionesProducidas);

        $depId = $this->depositoId;

        // Enriquecer con el stock disponible actual del depósito
        foreach ($sugeridos as &$item) {
            $stockDisp = 0.0;
            if ($depId) {
                $stockDisp = (float) (InventarioDeposito::where('producto_id', $item['insumo_id'])
                    ->where('deposito_id', $depId)
                    ->value('cantidad_disponible') ?? 0.0);
            }
            $item['stock_disponible'] = $stockDisp;
        }
        unset($item);

        $this->insumosReporte = $sugeridos;
    }

    /**
     * Reportar preparación de platillos y consumo de materiales de inventario
     */
    public function reportarProduccion(ServicioRecetas $servicio): void
    {
        /** @var Usuario $usuario */
        $usuario = Auth::user();

        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tieneRol('Cocinero') && !$usuario->tienePermiso('cocina.reportar'))) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'No tiene permisos para reportar producción de cocina.',
            ]);
            return;
        }

        if (!$this->productoId) {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => 'Por favor seleccione un platillo o receta a preparar.',
            ]);
            return;
        }

        if (!$this->depositoId) {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => 'Seleccione el depósito de donde se extrajeron los insumos.',
            ]);
            return;
        }

        if ($this->porcionesProducidas <= 0) {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => 'Indique una cantidad válida de platillos preparados (mayor a cero).',
            ]);
            return;
        }

        $plato = Producto::findOrFail($this->productoId);

        // Armar lista de insumos consumidos
        $insumosConsumidos = [];
        foreach ($this->insumosReporte as $item) {
            $cant = (float) ($item['cantidad_consumida'] ?? 0.0);
            if ($cant > 0) {
                $insumosConsumidos[] = [
                    'insumo_id' => $item['insumo_id'],
                    'cantidad_consumida' => $cant,
                ];
            }
        }

        if (empty($insumosConsumidos)) {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => 'Debe registrar al menos un ingrediente consumido para reportar la producción.',
            ]);
            return;
        }

        try {
            $produccion = $servicio->registrarProduccionCocina(
                producto: $plato,
                porcionesProducidas: (float) $this->porcionesProducidas,
                insumosConsumidos: $insumosConsumidos,
                depositoId: (int) $this->depositoId,
                cocineroId: (int) $usuario->id,
                observaciones: !empty($this->observaciones) ? trim($this->observaciones) : null
            );

            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "¡Producción registrada con éxito! Correlativo: {$produccion->correlativo}. {$this->porcionesProducidas}x '{$plato->nombre}' preparadas. Costo total: $" . number_format($produccion->costo_total, 2),
            ]);

            $this->observaciones = '';
            $this->recargarInsumos();
        } catch (Exception $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => $e->getMessage(),
            ]);
        }
    }

    // =========================================================================
    // CRUD DE RECETAS (CREAR, MODIFICAR, ELIMINAR RECETAS)
    // =========================================================================

    public function abrirModalNuevaReceta(): void
    {
        $this->recetaEdicionId = null;
        $this->receta_nombre = '';
        $this->receta_codigo_interno = 'REC-' . rand(1000, 9999);
        $this->receta_categoria_id = Categoria::first()?->id;
        $this->receta_unidad_id = UnidadMedida::where('abreviatura', 'UND')->value('id') ?? UnidadMedida::first()?->id;
        $this->receta_unidad_receta = 'PLATO';
        $this->receta_estacion = 'COCINA';
        $this->receta_rendimiento = 1.0;
        $this->receta_precio_venta = 5.0;
        $this->receta_ingredientes = [];
        $this->busquedaInsumoReceta = '';

        $this->mostrarModalReceta = true;
    }

    public function abrirModalEditarReceta(int $id): void
    {
        $p = Producto::with('receta.insumo.unidadMedida')->findOrFail($id);

        $this->recetaEdicionId = $p->id;
        $this->receta_nombre = $p->nombre;
        $this->receta_codigo_interno = $p->codigo_interno;
        $this->receta_categoria_id = $p->categoria_id;
        $this->receta_unidad_id = $p->unidad_medida_id;
        $this->receta_unidad_receta = $p->unidad_receta ?? 'PLATO';
        $this->receta_estacion = $p->estacion_preparacion ?? 'COCINA';
        $this->receta_rendimiento = (float) ($p->rendimiento_porciones > 0 ? $p->rendimiento_porciones : 1.0);
        $this->receta_precio_venta = (float) $p->precio_venta_base;
        $this->busquedaInsumoReceta = '';

        $this->receta_ingredientes = [];
        foreach ($p->receta as $item) {
            $insumo = $item->insumo;
            $costoUnit = (float) ($insumo?->costo_promedio > 0 ? $insumo->costo_promedio : $insumo?->ultimo_costo);
            $cantReq = (float) $item->cantidad_requerida;
            $merma = (float) $item->merma_porcentaje;
            $subtotal = round($cantReq * (1 + ($merma / 100)) * $costoUnit, 4);

            $this->receta_ingredientes[] = [
                'insumo_id' => $item->insumo_id,
                'nombre' => $insumo?->nombre ?? 'Insumo',
                'codigo_interno' => $insumo?->codigo_interno ?? '',
                'unidad' => $insumo?->unidad_receta ?? $insumo?->unidadMedida?->abreviatura ?? 'UND',
                'costo_unitario' => $costoUnit,
                'cantidad_requerida' => $cantReq,
                'merma_porcentaje' => $merma,
                'costo_subtotal' => $subtotal,
            ];
        }

        $this->mostrarModalReceta = true;
    }

    public function agregarInsumoReceta(int $insumoId): void
    {
        $insumo = Producto::with('unidadMedida')->find($insumoId);
        if (!$insumo) return;

        foreach ($this->receta_ingredientes as $item) {
            if ($item['insumo_id'] === $insumoId) {
                $this->dispatch('alerta', [
                    'tipo' => 'warning',
                    'mensaje' => "El ingrediente '{$insumo->nombre}' ya forma parte de esta receta.",
                ]);
                return;
            }
        }

        $costoUnit = (float) ($insumo->costo_promedio > 0 ? $insumo->costo_promedio : $insumo->ultimo_costo);

        $this->receta_ingredientes[] = [
            'insumo_id' => $insumo->id,
            'nombre' => $insumo->nombre,
            'codigo_interno' => $insumo->codigo_interno,
            'unidad' => $insumo->unidad_receta ?? $insumo->unidadMedida?->abreviatura ?? 'UND',
            'costo_unitario' => $costoUnit,
            'cantidad_requerida' => 1.0,
            'merma_porcentaje' => 0.0,
            'costo_subtotal' => $costoUnit,
        ];

        $this->busquedaInsumoReceta = '';
    }

    public function eliminarInsumoReceta(int $index): void
    {
        unset($this->receta_ingredientes[$index]);
        $this->receta_ingredientes = array_values($this->receta_ingredientes);
    }

    public function actualizarCantidadIngredienteReceta(int $index, float $cant): void
    {
        if (isset($this->receta_ingredientes[$index])) {
            $this->receta_ingredientes[$index]['cantidad_requerida'] = max(0.0001, $cant);
            $this->recalcularFilaReceta($index);
        }
    }

    public function actualizarMermaIngredienteReceta(int $index, float $merma): void
    {
        if (isset($this->receta_ingredientes[$index])) {
            $this->receta_ingredientes[$index]['merma_porcentaje'] = max(0.0, min(100.0, $merma));
            $this->recalcularFilaReceta($index);
        }
    }

    private function recalcularFilaReceta(int $index): void
    {
        $cant = (float) $this->receta_ingredientes[$index]['cantidad_requerida'];
        $merma = (float) $this->receta_ingredientes[$index]['merma_porcentaje'];
        $costoUnit = (float) $this->receta_ingredientes[$index]['costo_unitario'];
        $this->receta_ingredientes[$index]['costo_subtotal'] = round($cant * (1 + ($merma / 100)) * $costoUnit, 4);
    }

    public function guardarReceta(ServicioRecetas $servicio): void
    {
        /** @var Usuario $usuario */
        $usuario = Auth::user();

        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tieneRol('Cocinero') && !$usuario->tienePermiso('cocina.recetas'))) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'No tiene permisos para crear o modificar recetas de cocina.',
            ]);
            return;
        }

        $this->validate([
            'receta_nombre' => 'required|string|max:150',
            'receta_codigo_interno' => 'required|string|max:50',
            'receta_rendimiento' => 'required|numeric|min:0.1',
            'receta_precio_venta' => 'required|numeric|min:0.0',
            'receta_ingredientes' => 'required|array|min:1',
        ], [
            'receta_nombre.required' => 'El nombre del platillo es obligatorio.',
            'receta_rendimiento.min' => 'El rendimiento debe ser al menos 0.1 platos.',
            'receta_ingredientes.min' => 'Debe agregar al menos un ingrediente a la formulación de la receta.',
        ]);

        try {
            DB::transaction(function () use ($servicio) {
                if ($this->recetaEdicionId) {
                    $producto = Producto::findOrFail($this->recetaEdicionId);
                    $producto->update([
                        'nombre' => $this->receta_nombre,
                        'codigo_interno' => $this->receta_codigo_interno,
                        'categoria_id' => $this->receta_categoria_id,
                        'unidad_medida_id' => $this->receta_unidad_id,
                        'precio_venta_base' => $this->receta_precio_venta,
                        'tipo_producto' => Producto::TIPO_RECETA,
                        'estacion_preparacion' => $this->receta_estacion,
                        'unidad_receta' => $this->receta_unidad_receta,
                        'rendimiento_porciones' => max(0.1, (float) $this->receta_rendimiento),
                    ]);
                } else {
                    $categoriaId = $this->receta_categoria_id ?? Categoria::first()?->id ?? 1;
                    $unidadId = $this->receta_unidad_id ?? UnidadMedida::first()?->id ?? 1;

                    $producto = Producto::create([
                        'nombre' => $this->receta_nombre,
                        'codigo_interno' => $this->receta_codigo_interno,
                        'descripcion' => "Platillo preparado bajo receta: {$this->receta_nombre}",
                        'categoria_id' => $categoriaId,
                        'unidad_medida_id' => $unidadId,
                        'costo_promedio' => 0.0,
                        'ultimo_costo' => 0.0,
                        'precio_venta_base' => $this->receta_precio_venta,
                        'alicuota_iva' => 0.00,
                        'tipo_producto' => Producto::TIPO_RECETA,
                        'estacion_preparacion' => $this->receta_estacion,
                        'unidad_receta' => $this->receta_unidad_receta,
                        'rendimiento_porciones' => max(0.1, (float) $this->receta_rendimiento),
                        'activo' => true,
                    ]);
                }

                $servicio->guardarReceta(
                    producto: $producto,
                    ingredientes: $this->receta_ingredientes,
                    rendimiento: (float) $this->receta_rendimiento,
                    unidadReceta: $this->receta_unidad_receta,
                    estacion: $this->receta_estacion
                );
            });

            $this->mostrarModalReceta = false;
            $this->dispatch('alerta', [
                'tipo' => 'success',
                'mensaje' => "Receta '{$this->receta_nombre}' guardada exitosamente.",
            ]);

            // Si estábamos preparando este plato, recargar
            if ($this->productoId === $this->recetaEdicionId) {
                $this->recargarInsumos();
            }
        } catch (Exception $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'Error al guardar la receta: ' . $e->getMessage(),
            ]);
        }
    }

    public function eliminarReceta(int $id, ServicioRecetas $servicio): void
    {
        /** @var Usuario $usuario */
        $usuario = Auth::user();

        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tieneRol('Cocinero') && !$usuario->tienePermiso('cocina.recetas'))) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'No tiene permisos para eliminar recetas de cocina.',
            ]);
            return;
        }

        try {
            $producto = Producto::findOrFail($id);
            $nombre = $producto->nombre;
            $servicio->eliminarReceta($producto);

            $this->dispatch('alerta', [
                'tipo' => 'info',
                'mensaje' => "Receta del platillo '{$nombre}' eliminada. Los ingredientes han sido desvinculados.",
            ]);

            if ($this->productoId === $id) {
                $this->productoId = null;
                $this->insumosReporte = [];
            }
        } catch (Exception $e) {
            $this->dispatch('alerta', [
                'tipo' => 'error',
                'mensaje' => 'No se pudo eliminar la receta: ' . $e->getMessage(),
            ]);
        }
    }

    public function verDetalleProduccion(int $produccionId): void
    {
        $this->detalleProduccionModalId = $produccionId;
    }

    public function cerrarDetalleProduccion(): void
    {
        $this->detalleProduccionModalId = null;
    }

    public function render()
    {
        // 1. Catálogo de recetas para el selector de preparación
        $platosReceta = Producto::where('tipo_producto', Producto::TIPO_RECETA)
            ->where('activo', true)
            ->when(!empty($this->busquedaPlato), function ($q) {
                $term = '%' . trim($this->busquedaPlato) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('nombre', 'like', $term)
                        ->orWhere('codigo_interno', 'like', $term);
                });
            })
            ->withCount('receta')
            ->orderBy('nombre')
            ->get();

        // 2. Depósitos disponibles
        $depositos = Deposito::where('activo', true)->orderBy('nombre')->get();

        // 3. Insumos disponibles para agregar a una receta (excluyendo el plato mismo)
        $insumosParaReceta = [];
        if ($this->mostrarModalReceta && !empty($this->busquedaInsumoReceta)) {
            $term = '%' . trim($this->busquedaInsumoReceta) . '%';
            $insumosParaReceta = Producto::where('activo', true)
                ->where('tipo_producto', '!=', Producto::TIPO_COMBO)
                ->when($this->recetaEdicionId, fn($q) => $q->where('id', '!=', $this->recetaEdicionId))
                ->where(function ($q) use ($term) {
                    $q->where('nombre', 'like', $term)
                      ->orWhere('codigo_interno', 'like', $term)
                      ->orWhere('codigo_barras', 'like', $term);
                })
                ->take(8)
                ->get();
        }

        // 4. Historial de órdenes de producción de cocina
        $historialProducciones = ModeloProduccionCocina::with(['producto', 'cocinero', 'deposito', 'detalles.insumo'])
            ->when(!empty($this->busquedaHistorial), function ($q) {
                $term = '%' . trim($this->busquedaHistorial) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('correlativo', 'like', $term)
                        ->orWhereHas('producto', fn($p) => $p->where('nombre', 'like', $term))
                        ->orWhereHas('cocinero', fn($u) => $u->where('nombre', 'like', $term));
                });
            })
            ->orderByDesc('fecha')
            ->paginate(10);

        // 5. Producción seleccionada para el modal de detalle
        $produccionDetalle = null;
        if ($this->detalleProduccionModalId) {
            $produccionDetalle = ModeloProduccionCocina::with(['producto', 'cocinero', 'deposito', 'detalles.insumo.unidadMedida'])
                ->find($this->detalleProduccionModalId);
        }

        $categorias = Categoria::orderBy('nombre')->get();
        $unidades = UnidadMedida::orderBy('nombre')->get();

        $platoSeleccionado = $this->productoId ? Producto::find($this->productoId) : null;

        // Cálculos dinámicos de costos
        $costoTotalConsumo = array_sum(array_column($this->insumosReporte, 'costo_subtotal'));
        $costoUnitarioEstimado = $this->porcionesProducidas > 0 ? round($costoTotalConsumo / $this->porcionesProducidas, 4) : 0.0;

        return view('livewire.restaurante.produccion-cocina', [
            'platosReceta' => $platosReceta,
            'depositos' => $depositos,
            'insumosParaReceta' => $insumosParaReceta,
            'historialProducciones' => $historialProducciones,
            'produccionDetalle' => $produccionDetalle,
            'categorias' => $categorias,
            'unidades' => $unidades,
            'platoSeleccionado' => $platoSeleccionado,
            'costoTotalConsumo' => $costoTotalConsumo,
            'costoUnitarioEstimado' => $costoUnitarioEstimado,
        ]);
    }
}
