<?php

namespace App\Livewire\Admin;

use App\Models\BitacoraAuditoria;
use App\Models\Categoria;
use App\Models\Deposito;
use App\Models\InventarioDeposito;
use App\Models\Producto;
use App\Models\ProductoReceta;
use App\Models\TasaCambio;
use App\Models\UnidadMedida;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class GestionProductos extends Component
{
    use WithPagination;
    use WithFileUploads;

    public string $busqueda = '';
    public string $filtroCategoria = '';
    public bool $mostrarModal = false;
    #[Locked]
    public ?int $productoIdEdicion = null;

    // Subida y almacenamiento de imagen
    public $archivoImagen = null;

    // Tasa oficial para cotización
    public float $tasaCambio = 45.5000;

    // Campos de Producto
    #[Rule('required|min:3|max:180', message: 'El nombre del producto es obligatorio.')]
    public string $nombre = '';

    #[Rule('required|max:50', message: 'El código interno es obligatorio.')]
    public string $codigo_interno = '';

    public ?string $codigo_barras = '';
    public ?string $descripcion = '';

    #[Rule('required|exists:categorias,id', message: 'Seleccione una categoría válida.')]
    public int $categoria_id = 1;

    #[Rule('required|exists:unidades_medida,id', message: 'Seleccione una unidad de medida.')]
    public int $unidad_medida_id = 1;

    public float $costo_promedio = 0.0000;

    #[Rule('required|numeric|min:0', message: 'El precio debe ser un número válido.')]
    public float $precio_venta_base = 0.00;

    public float $margenGananciaPorcentaje = 30.0;
    public float $alicuota_iva = 16.00;
    public float $stock_minimo = 5.0;
    public float $stock_maximo = 100.0;
    public ?string $imagen_url = '';
    public bool $activo = true;

    // Configuración de Pesable y Empaque (Cajas / Bultos)
    public bool $es_pesable = false;
    public float $unidades_por_caja = 1.0;

    // Configuración de Combos / Kits
    public bool $es_combo = false;
    public array $componentesCombo = [];
    public string $busquedaComponente = '';

    // Extensión Gastronómica y Recetas / Escandallo
    public string $tipo_producto = 'SIMPLE'; // SIMPLE, COMBO, RECETA, INSUMO
    public string $estacion_preparacion = 'NINGUNA'; // NINGUNA, COCINA, BARRA
    public string $unidad_receta = 'UNIDAD'; // UNIDAD, GRAMO, MILILITRO
    public float $rendimiento_porciones = 1.0; // Cantidad de platos/porciones que rinde la receta
    public array $recetaIngredientes = [];
    public string $busquedaInsumo = '';
    public string $pestanaActiva = 'general'; // general, combo, presentaciones, receta

    // Presentaciones Mayoristas (Mayor y Detal)
    public array $presentacionesMayor = [];

    // Stock Inicial al crear
    public float $stockInicial = 10.0;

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

    public function updatedUnidadMedidaId(): void
    {
        $unidad = \App\Models\UnidadMedida::find($this->unidadMedida_id ?? $this->unidad_medida_id);
        if ($unidad && $unidad->es_pesable) {
            $this->es_pesable = true;
        }
    }

    public function updatedCostoPromedio(): void
    {
        $costo = (float) $this->costo_promedio;
        $decimales = $this->es_pesable ? 4 : 2;
        if ($costo > 0 && $this->margenGananciaPorcentaje > 0) {
            $this->precio_venta_base = round($costo * (1 + ($this->margenGananciaPorcentaje / 100)), $decimales);
        }
    }

    public function updatedMargenGananciaPorcentaje(): void
    {
        $costo = (float) $this->costo_promedio;
        $margen = (float) $this->margenGananciaPorcentaje;
        $decimales = $this->es_pesable ? 4 : 2;
        if ($costo > 0) {
            $this->precio_venta_base = round($costo * (1 + ($margen / 100)), $decimales);
        }
    }

    public function updatedPrecioVentaBase(): void
    {
        $costo = (float) $this->costo_promedio;
        $precio = (float) $this->precio_venta_base;
        if ($costo > 0 && $precio > 0) {
            $this->margenGananciaPorcentaje = round((($precio - $costo) / $costo) * 100, 2);
        }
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
        
        $dep = Deposito::where('es_principal', true)->first() ?? Deposito::first();
        $this->depositoStockId = $dep?->id ?? 1;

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
        if (!$this->productoStockId) return;

        $this->validate([
            'cantidadLlegada' => 'required|numeric|min:0.01',
            'depositoStockId' => 'required|exists:depositos,id',
        ], [
            'cantidadLlegada.min' => 'Ingrese una cantidad que llegó mayor a 0 para sumar al inventario.',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () {
            $producto = Producto::with('unidadMedida')->lockForUpdate()->findOrFail($this->productoStockId);
            $cantidadSumar = (float) $this->cantidadLlegada;

            $inventario = InventarioDeposito::obtenerOCrear($producto->id, (int) $this->depositoStockId);

            $stockAnterior = (float) $inventario->cantidad_disponible;
            $inventario->increment('cantidad_disponible', $cantidadSumar);
            $stockNuevo = $stockAnterior + $cantidadSumar;

            // Registrar movimiento de inventario / kárdex
            do {
                $correlativo = 'MOV-' . strtoupper(\Illuminate\Support\Str::random(8));
            } while (\App\Models\MovimientoInventario::where('correlativo', $correlativo)->exists());

            $mov = \App\Models\MovimientoInventario::create([
                'correlativo' => $correlativo,
                'tipo_movimiento' => 'ENTRADA',
                'deposito_origen_id' => $this->depositoStockId,
                'deposito_destino_id' => null,
                'documento_tipo' => 'REPOSICION_CALCULADORA',
                'motivo' => $this->motivoSumaStock . " (Existente: {$stockAnterior} + Llegó: {$cantidadSumar} = Total: {$stockNuevo})",
                'fecha' => now(),
                'usuario_id' => Auth::id(),
            ]);

            \App\Models\DetalleMovimientoInventario::create([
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
        if (!Auth::user()->tieneRol('Administrador') && !Auth::user()->tienePermiso('productos.revisar') && !Auth::user()->tienePermiso('precios.revisar')) {
            $this->redirectRoute('pos', navigate: true);
        }

        $this->tasaCambio = TasaCambio::obtenerTasaOficial('USD', 'VES');

        $primeraCat = Categoria::first();
        if ($primeraCat) {
            $this->categoria_id = $primeraCat->id;
        }

        $primeraUnidad = UnidadMedida::first();
        if ($primeraUnidad) {
            $this->unidad_medida_id = $primeraUnidad->id;
        }
    }

    /**
     * Productos disponibles para añadir como componentes a un combo (evitando auto-referencia)
     */
    public function getComponentesDisponiblesProperty(): \Illuminate\Support\Collection
    {
        $q = Producto::where('activo', true)
            ->where('es_combo', false);

        if ($this->productoIdEdicion) {
            $q->where('id', '!=', $this->productoIdEdicion);
        }

        if (trim($this->busquedaComponente) !== '') {
            $q->where(function ($sub) {
                $sub->whereLike('nombre', '%' . $this->busquedaComponente . '%', caseSensitive: false)
                    ->orWhereLike('codigo_interno', '%' . $this->busquedaComponente . '%', caseSensitive: false)
                    ->orWhereLike('codigo_barras', '%' . $this->busquedaComponente . '%', caseSensitive: false);
            });
        }

        return $q->take(8)->get();
    }

    public function agregarComponenteCombo(int $componenteId, float $cantidad = 1.0): void
    {
        if ($this->productoIdEdicion && $this->productoIdEdicion === $componenteId) {
            $this->dispatch('alerta', [
                'tipo' => 'warning',
                'mensaje' => 'No puedes añadir este mismo producto como componente de sí mismo.',
            ]);
            return;
        }

        $componente = Producto::findOrFail($componenteId);
        $encontrado = false;

        foreach ($this->componentesCombo as $i => $item) {
            if ($item['producto_componente_id'] === $componente->id) {
                $this->componentesCombo[$i]['cantidad'] += $cantidad;
                $encontrado = true;
                break;
            }
        }

        if (!$encontrado) {
            $this->componentesCombo[] = [
                'producto_componente_id' => $componente->id,
                'nombre' => $componente->nombre,
                'cantidad' => $cantidad,
                'costo_unitario' => (float) $componente->costo_promedio,
            ];
        }

        $this->busquedaComponente = '';
        $this->recalcularCostoDesdeComponentes();
    }

    public function eliminarComponenteCombo(int $index): void
    {
        unset($this->componentesCombo[$index]);
        $this->componentesCombo = array_values($this->componentesCombo);
        $this->recalcularCostoDesdeComponentes();
    }

    public function actualizarCantidadComponente(int $index, float $cantidad): void
    {
        if (isset($this->componentesCombo[$index])) {
            $this->componentesCombo[$index]['cantidad'] = max(0.0001, $cantidad);
            $this->recalcularCostoDesdeComponentes();
        }
    }

    public function recalcularCostoDesdeComponentes(): void
    {
        if (!$this->es_combo) return;

        $costoTotal = 0.0;
        foreach ($this->componentesCombo as $item) {
            $costoTotal += (float) $item['cantidad'] * (float) $item['costo_unitario'];
        }

        $this->costo_promedio = round($costoTotal, 4);

        if ($this->margenGananciaPorcentaje > 0) {
            $this->precio_venta_base = round($this->costo_promedio * (1 + ($this->margenGananciaPorcentaje / 100)), 2);
        }
    }

    public function updatedEsCombo(): void
    {
        if ($this->es_combo) {
            $this->tipo_producto = 'COMBO';
            $this->recalcularCostoDesdeComponentes();
        } else {
            if ($this->tipo_producto === 'COMBO') {
                $this->tipo_producto = 'SIMPLE';
            }
        }
    }

    public function updatedTipoProducto(): void
    {
        if ($this->tipo_producto === 'COMBO') {
            $this->es_combo = true;
            $this->pestanaActiva = 'combo';
            $this->recalcularCostoDesdeComponentes();
        } elseif ($this->tipo_producto === 'RECETA') {
            $this->es_combo = false;
            $this->pestanaActiva = 'receta';
            if ($this->estacion_preparacion === 'NINGUNA') {
                $this->estacion_preparacion = 'COCINA';
            }
            $this->recalcularCostoDesdeReceta();
        } else {
            $this->es_combo = false;
        }
    }

    /**
     * Gestión de Recetas / Escandallos (Platos Compuestos)
     */
    public function agregarIngredienteReceta(int $insumoId): void
    {
        $insumo = Producto::with('unidadMedida')->find($insumoId);
        if (!$insumo) return;

        foreach ($this->recetaIngredientes as $item) {
            if ($item['insumo_id'] === $insumoId) {
                $this->dispatch('alerta', [
                    'tipo' => 'warning',
                    'mensaje' => "El insumo '{$insumo->nombre}' ya está agregado a la receta.",
                ]);
                return;
            }
        }

        $costoUnit = (float) $insumo->costo_promedio;

        $this->recetaIngredientes[] = [
            'id' => null,
            'insumo_id' => $insumo->id,
            'nombre' => $insumo->nombre,
            'codigo_interno' => $insumo->codigo_interno,
            'unidad' => $insumo->unidad_receta ?? $insumo->unidadMedida?->codigo ?? 'UND',
            'costo_unitario' => $costoUnit,
            'cantidad_requerida' => 1.0,
            'merma_porcentaje' => 0.0,
            'costo_subtotal' => $costoUnit,
        ];

        $this->busquedaInsumo = '';
        $this->recalcularCostoDesdeReceta();

        $this->dispatch('alerta', [
            'tipo' => 'success',
            'mensaje' => "Insumo '{$insumo->nombre}' agregado a la receta.",
        ]);
    }

    public function eliminarIngredienteReceta(int $index): void
    {
        unset($this->recetaIngredientes[$index]);
        $this->recetaIngredientes = array_values($this->recetaIngredientes);
        $this->recalcularCostoDesdeReceta();
    }

    public function actualizarCantidadIngrediente(int $index, float $cantidad): void
    {
        if (isset($this->recetaIngredientes[$index])) {
            $this->recetaIngredientes[$index]['cantidad_requerida'] = max(0.0001, $cantidad);
            $this->recalcularItemReceta($index);
            $this->recalcularCostoDesdeReceta();
        }
    }

    public function actualizarMermaIngrediente(int $index, float $merma): void
    {
        if (isset($this->recetaIngredientes[$index])) {
            $this->recetaIngredientes[$index]['merma_porcentaje'] = max(0.0, min(100.0, $merma));
            $this->recalcularItemReceta($index);
            $this->recalcularCostoDesdeReceta();
        }
    }

    private function recalcularItemReceta(int $index): void
    {
        $cant = (float) $this->recetaIngredientes[$index]['cantidad_requerida'];
        $merma = (float) $this->recetaIngredientes[$index]['merma_porcentaje'];
        $costoUnit = (float) $this->recetaIngredientes[$index]['costo_unitario'];

        $cantEfectiva = $cant * (1 + ($merma / 100));
        $this->recetaIngredientes[$index]['costo_subtotal'] = round($cantEfectiva * $costoUnit, 4);
    }

    public function recalcularCostoDesdeReceta(): void
    {
        if ($this->tipo_producto !== 'RECETA') return;

        $costoTotal = 0.0;
        foreach ($this->recetaIngredientes as $index => $item) {
            $cant = (float) $item['cantidad_requerida'];
            $merma = (float) $item['merma_porcentaje'];
            $costoUnit = (float) $item['costo_unitario'];
            $subtotal = round($cant * (1 + ($merma / 100)) * $costoUnit, 4);
            $this->recetaIngredientes[$index]['costo_subtotal'] = $subtotal;
            $costoTotal += $subtotal;
        }

        $rendimiento = max(0.01, (float) $this->rendimiento_porciones);
        $this->costo_promedio = round($costoTotal / $rendimiento, 4);

        if ($this->margenGananciaPorcentaje > 0 && $this->costo_promedio > 0) {
            $this->precio_venta_base = round($this->costo_promedio * (1 + ($this->margenGananciaPorcentaje / 100)), 2);
        }
    }

    public function getInsumosDisponiblesProperty()
    {
        $term = trim($this->busquedaInsumo);
        if (strlen($term) < 1) {
            return collect();
        }

        return Producto::with('unidadMedida')
            ->where('activo', true)
            ->where(function ($q) use ($term) {
                $q->whereLike('nombre', "%{$term}%", caseSensitive: false)
                  ->orWhereLike('codigo_interno', "%{$term}%", caseSensitive: false)
                  ->orWhereLike('codigo_barras', "%{$term}%", caseSensitive: false);
            })
            ->when($this->productoIdEdicion, fn($q) => $q->where('id', '!=', $this->productoIdEdicion))
            ->take(8)
            ->get();
    }

    /**
     * Gestión de Presentaciones Mayoristas (Bultos, Cajas, Displays)
     */
    public function agregarPresentacionMayor(): void
    {
        $unidades = 24.0;
        $precioUnit = (float) $this->precio_venta_base;
        $precioPaquete = round($precioUnit * $unidades * 0.85, 2); // 15% de ahorro sugerido

        $this->presentacionesMayor[] = [
            'id' => null,
            'nombre' => 'Bulto x ' . (int)$unidades,
            'unidades_por_paquete' => $unidades,
            'codigo_barras' => '',
            'precio_paquete_usd' => $precioPaquete,
            'precio_unitario_usd' => round($precioPaquete / $unidades, 4),
            'es_principal' => empty($this->presentacionesMayor),
            'activo' => true,
        ];
    }

    public function eliminarPresentacionMayor(int $index): void
    {
        unset($this->presentacionesMayor[$index]);
        $this->presentacionesMayor = array_values($this->presentacionesMayor);
    }

    public function actualizarPrecioPaqueteMayor(int $index, float $precioPaquete): void
    {
        if (isset($this->presentacionesMayor[$index])) {
            $unids = max(1.0, (float) ($this->presentacionesMayor[$index]['unidades_por_paquete'] ?? 1.0));
            $this->presentacionesMayor[$index]['precio_paquete_usd'] = max(0, $precioPaquete);
            $this->presentacionesMayor[$index]['precio_unitario_usd'] = round(max(0, $precioPaquete) / $unids, 4);
        }
    }

    public function actualizarPrecioUnitarioMayor(int $index, float $precioUnitario): void
    {
        if (isset($this->presentacionesMayor[$index])) {
            $unids = max(1.0, (float) ($this->presentacionesMayor[$index]['unidades_por_paquete'] ?? 1.0));
            $this->presentacionesMayor[$index]['precio_unitario_usd'] = max(0, $precioUnitario);
            $this->presentacionesMayor[$index]['precio_paquete_usd'] = round(max(0, $precioUnitario) * $unids, 4);
        }
    }

    public function actualizarUnidadesPaqueteMayor(int $index, float $unidades): void
    {
        if (isset($this->presentacionesMayor[$index])) {
            $unids = max(1.0, $unidades);
            $this->presentacionesMayor[$index]['unidades_por_paquete'] = $unids;
            $pu = (float) ($this->presentacionesMayor[$index]['precio_unitario_usd'] ?? 0);
            if ($pu > 0) {
                $this->presentacionesMayor[$index]['precio_paquete_usd'] = round($pu * $unids, 4);
            } else {
                $pp = (float) ($this->presentacionesMayor[$index]['precio_paquete_usd'] ?? 0);
                $this->presentacionesMayor[$index]['precio_unitario_usd'] = round($pp / $unids, 4);
            }
        }
    }

    public function abrirModalCrear(): void
    {
        $this->reset([
            'productoIdEdicion', 'nombre', 'codigo_barras', 'descripcion',
            'costo_promedio', 'precio_venta_base', 'imagen_url', 'archivoImagen'
        ]);

        $this->es_combo = false;
        $this->tipo_producto = 'SIMPLE';
        $this->estacion_preparacion = 'NINGUNA';
        $this->unidad_receta = 'UNIDAD';
        $this->rendimiento_porciones = 1.0;
        $this->componentesCombo = [];
        $this->presentacionesMayor = [];
        $this->recetaIngredientes = [];
        $this->busquedaComponente = '';
        $this->busquedaInsumo = '';
        $this->pestanaActiva = 'general';

        do {
            $codigoSugerido = 'ART-' . rand(10000, 99999);
        } while (Producto::where('codigo_interno', $codigoSugerido)->exists());
        $this->codigo_interno = $codigoSugerido;

        $this->alicuota_iva = 16.00;
        $this->stock_minimo = 5.0;
        $this->stock_maximo = 100.0;
        $this->stockInicial = 20.0;
        $this->margenGananciaPorcentaje = 30.0;
        $this->es_pesable = false;
        $this->unidades_por_caja = 1.0;
        $this->activo = true;

        $this->mostrarModal = true;
    }

    public function abrirModalEditar(int $id): void
    {
        $p = Producto::findOrFail($id);
        $this->productoIdEdicion = $p->id;
        $this->nombre = $p->nombre;
        $this->codigo_interno = $p->codigo_interno;
        $this->codigo_barras = $p->codigo_barras;
        $this->descripcion = $p->descripcion;
        $this->categoria_id = $p->categoria_id;
        $this->unidad_medida_id = $p->unidad_medida_id;
        $this->costo_promedio = (float) $p->costo_promedio;
        $this->precio_venta_base = (float) $p->precio_venta_base;
        $this->es_pesable = (bool) $p->es_pesable;
        $this->unidades_por_caja = (float) ($p->unidades_por_caja ?: 1.0);
        $this->es_combo = (bool) $p->es_combo;
        $this->tipo_producto = $p->tipo_producto ?? ($p->es_combo ? 'COMBO' : 'SIMPLE');
        $this->estacion_preparacion = $p->estacion_preparacion ?? 'NINGUNA';
        $this->unidad_receta = $p->unidad_receta ?? 'UNIDAD';
        $this->rendimiento_porciones = (float) ($p->rendimiento_porciones > 0 ? $p->rendimiento_porciones : 1.0);
        $this->busquedaComponente = '';
        $this->busquedaInsumo = '';
        $this->pestanaActiva = $this->tipo_producto === 'RECETA' ? 'receta' : ($this->es_combo ? 'combo' : 'general');

        // Cargar ingredientes de la receta
        $this->recetaIngredientes = [];
        foreach ($p->receta()->with('insumo.unidadMedida')->get() as $item) {
            $costoUnit = (float) ($item->insumo?->costo_promedio ?? 0);
            $cantReq = (float) $item->cantidad_requerida;
            $merma = (float) $item->merma_porcentaje;
            $subtotal = round($cantReq * (1 + ($merma / 100)) * $costoUnit, 4);

            $this->recetaIngredientes[] = [
                'id' => $item->id,
                'insumo_id' => $item->insumo_id,
                'nombre' => $item->insumo?->nombre ?? 'Insumo',
                'codigo_interno' => $item->insumo?->codigo_interno ?? '',
                'unidad' => $item->insumo?->unidad_receta ?? $item->insumo?->unidadMedida?->codigo ?? 'UND',
                'costo_unitario' => $costoUnit,
                'cantidad_requerida' => $cantReq,
                'merma_porcentaje' => $merma,
                'costo_subtotal' => $subtotal,
            ];
        }

        // Cargar componentes del combo
        $this->componentesCombo = [];
        foreach ($p->componentesCombo()->with('componente')->get() as $item) {
            $this->componentesCombo[] = [
                'producto_componente_id' => $item->producto_componente_id,
                'nombre' => $item->componente?->nombre ?? 'Componente',
                'cantidad' => (float) $item->cantidad,
                'costo_unitario' => (float) ($item->componente?->costo_promedio ?? 0),
            ];
        }
        if (empty($this->componentesCombo) && $p->combos()->exists()) {
            foreach ($p->combos()->with('productoComponente')->get() as $item) {
                $this->componentesCombo[] = [
                    'producto_componente_id' => $item->producto_componente_id,
                    'nombre' => $item->productoComponente?->nombre ?? 'Componente',
                    'cantidad' => (float) $item->cantidad_requerida,
                    'costo_unitario' => (float) ($item->productoComponente?->costo_promedio ?? 0),
                ];
            }
        }

        // Cargar presentaciones mayoristas
        $this->presentacionesMayor = [];
        foreach ($p->presentaciones as $pres) {
            $this->presentacionesMayor[] = [
                'id' => $pres->id,
                'nombre' => $pres->nombre,
                'unidades_por_paquete' => (float) $pres->unidades_por_paquete,
                'codigo_barras' => $pres->codigo_barras ?? '',
                'precio_paquete_usd' => (float) $pres->precio_paquete_usd,
                'precio_unitario_usd' => (float) $pres->precio_unitario_usd,
                'es_principal' => (bool) $pres->es_principal,
                'activo' => (bool) $pres->activo,
            ];
        }

        if ($this->costo_promedio > 0 && $this->precio_venta_base > 0) {
            $this->margenGananciaPorcentaje = round((($this->precio_venta_base - $this->costo_promedio) / $this->costo_promedio) * 100, 2);
        } else {
            $this->margenGananciaPorcentaje = 30.0;
        }

        $this->alicuota_iva = (float) $p->alicuota_iva;
        $this->stock_minimo = (float) $p->stock_minimo;
        $this->stock_maximo = (float) $p->stock_maximo;
        $this->imagen_url = $p->imagen_url ?? '';
        $this->archivoImagen = null;
        $this->activo = (bool) $p->activo;

        $this->mostrarModal = true;
    }

    public function guardarProducto(): void
    {
        $usuario = Auth::user();
        if (!$usuario || (!$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('productos.modificar') && !$usuario->tienePermiso('productos.crear'))) {
            abort(403, 'No posee autorización para crear o modificar productos.');
        }

        // 1. Procesar subida de archivo local de imagen si se adjuntó
        if ($this->archivoImagen) {
            $this->validate([
                'archivoImagen' => 'image|mimes:jpeg,jpg,png,webp|max:5120',
            ], [
                'archivoImagen.image' => 'El archivo seleccionado debe ser una imagen válida.',
                'archivoImagen.mimes' => 'Formatos de imagen permitidos: JPG, PNG o WEBP.',
                'archivoImagen.max' => 'La imagen no puede pesar más de 5 MB.',
            ]);

            $nombreArchivo = 'prod_' . time() . '_' . Str::random(8) . '.' . $this->archivoImagen->getClientOriginalExtension();
            $ruta = $this->archivoImagen->storeAs('productos', $nombreArchivo, 'public');
            $this->imagen_url = Storage::url($ruta);
            $this->archivoImagen = null;
        }

        if ($this->imagen_url !== null) {
            $this->imagen_url = trim($this->imagen_url);
            if ($this->imagen_url === '') {
                $this->imagen_url = null;
            }
        }

        $reglasComunes = [
            'nombre' => 'required|min:3|max:180',
            'precio_venta_base' => 'required|numeric|min:0',
            'categoria_id' => 'required|exists:categorias,id',
            'unidad_medida_id' => 'required|exists:unidades_medida,id',
            'imagen_url' => 'nullable|string|max:255',
        ];

        $mensajesValidacion = [
            'imagen_url.max' => 'El enlace o ruta de la imagen no puede tener más de 255 caracteres.',
        ];

        $mensaje = '';
        DB::transaction(function () use ($reglasComunes, $mensajesValidacion, &$mensaje) {
            if ($this->productoIdEdicion) {
                $this->validate(array_merge($reglasComunes, [
                    'codigo_interno' => 'required|max:50|unique:productos,codigo_interno,' . $this->productoIdEdicion,
                    'codigo_barras' => 'nullable|max:60|unique:productos,codigo_barras,' . $this->productoIdEdicion,
                ]), $mensajesValidacion);

                $p = Producto::lockForUpdate()->findOrFail($this->productoIdEdicion);
                $p->update([
                    'nombre' => $this->nombre,
                    'codigo_interno' => $this->codigo_interno,
                    'codigo_barras' => $this->codigo_barras ?: null,
                    'descripcion' => $this->descripcion,
                    'categoria_id' => $this->categoria_id,
                    'unidad_medida_id' => $this->unidad_medida_id,
                    'costo_promedio' => $this->costo_promedio,
                    'ultimo_costo' => $this->costo_promedio,
                    'precio_venta_base' => $this->precio_venta_base,
                    'alicuota_iva' => $this->alicuota_iva,
                    'stock_minimo' => $this->stock_minimo,
                    'stock_maximo' => $this->stock_maximo,
                    'imagen_url' => $this->imagen_url,
                    'es_pesable' => $this->es_pesable,
                    'es_combo' => $this->es_combo,
                    'tipo_producto' => $this->tipo_producto,
                    'estacion_preparacion' => $this->estacion_preparacion,
                    'unidad_receta' => $this->unidad_receta,
                    'rendimiento_porciones' => max(0.01, (float) $this->rendimiento_porciones),
                    'unidades_por_caja' => max(0.0001, (float) $this->unidades_por_caja),
                    'activo' => $this->activo,
                ]);

                $accion = 'EDITAR';
                $mensaje = "Producto '{$p->nombre}' actualizado con éxito.";
            } else {
                $this->validate(array_merge($reglasComunes, [
                    'codigo_interno' => 'required|max:50|unique:productos,codigo_interno',
                    'codigo_barras' => 'nullable|max:60|unique:productos,codigo_barras',
                ]), $mensajesValidacion);

                $p = Producto::create([
                    'nombre' => $this->nombre,
                    'codigo_interno' => $this->codigo_interno,
                    'codigo_barras' => $this->codigo_barras ?: null,
                    'descripcion' => $this->descripcion,
                    'categoria_id' => $this->categoria_id,
                    'unidad_medida_id' => $this->unidad_medida_id,
                    'costo_promedio' => $this->costo_promedio,
                    'ultimo_costo' => $this->costo_promedio,
                    'precio_venta_base' => $this->precio_venta_base,
                    'alicuota_iva' => $this->alicuota_iva,
                    'stock_minimo' => $this->stock_minimo,
                    'stock_maximo' => $this->stock_maximo,
                    'imagen_url' => $this->imagen_url,
                    'cuenta_inventario_codigo' => '1.1.03.01.001',
                    'cuenta_costo_codigo' => '5.1.01.01.001',
                    'cuenta_venta_codigo' => '4.1.01.01.001',
                    'es_pesable' => $this->es_pesable,
                    'es_combo' => $this->es_combo,
                    'tipo_producto' => $this->tipo_producto,
                    'estacion_preparacion' => $this->estacion_preparacion,
                    'unidad_receta' => $this->unidad_receta,
                    'rendimiento_porciones' => max(0.01, (float) $this->rendimiento_porciones),
                    'unidades_por_caja' => max(0.0001, (float) $this->unidades_por_caja),
                    'activo' => $this->activo,
                ]);

                // Asignar stock inicial al depósito principal (evita UniqueConstraintViolationException)
                $dep = Deposito::where('es_principal', true)->first() ?? Deposito::first();
                if ($dep) {
                    $invDep = InventarioDeposito::obtenerOCrear($p->id, $dep->id, max(0, (float) $this->stockInicial));
                    if ((float) $invDep->cantidad_disponible !== (float) max(0, (float) $this->stockInicial)) {
                        $invDep->update(['cantidad_disponible' => max(0, (float) $this->stockInicial)]);
                    }
                }

                $accion = 'CREAR';
                $mensaje = "Nuevo producto '{$p->nombre}' registrado en inventario.";
            }

            // Sincronizar componentes del combo
            \App\Models\ProductoComboItem::where('producto_combo_id', $p->id)->delete();
            if ($this->es_combo && !empty($this->componentesCombo)) {
                foreach ($this->componentesCombo as $compItem) {
                    \App\Models\ProductoComboItem::create([
                        'producto_combo_id' => $p->id,
                        'producto_componente_id' => $compItem['producto_componente_id'],
                        'cantidad' => max(0.0001, (float) $compItem['cantidad']),
                    ]);
                }
                $p->recalcularCostoCombo();
            }

            // Sincronizar ingredientes de la receta / escandallo
            ProductoReceta::where('producto_padre_id', $p->id)->delete();
            if ($this->tipo_producto === 'RECETA' && !empty($this->recetaIngredientes)) {
                foreach ($this->recetaIngredientes as $recItem) {
                    ProductoReceta::create([
                        'producto_padre_id' => $p->id,
                        'insumo_id' => $recItem['insumo_id'],
                        'cantidad_requerida' => max(0.0001, (float) $recItem['cantidad_requerida']),
                        'merma_porcentaje' => max(0.0, (float) ($recItem['merma_porcentaje'] ?? 0.0)),
                    ]);
                }
            }

            // Sincronizar presentaciones mayoristas
            $idsConservados = [];
            foreach ($this->presentacionesMayor as $pm) {
                $nombrePres = trim($pm['nombre'] ?? '');
                if ($nombrePres === '') continue;

                $unidadesPres = max(1.0, (float) ($pm['unidades_por_paquete'] ?? 1.0));
                $paqueteUsd = max(0.0, (float) ($pm['precio_paquete_usd'] ?? 0.0));
                $unitarioUsd = (float) ($pm['precio_unitario_usd'] ?? 0.0);
                if ($unitarioUsd <= 0 && $paqueteUsd > 0) {
                    $unitarioUsd = round($paqueteUsd / $unidadesPres, 4);
                }
                $codBarras = trim($pm['codigo_barras'] ?? '');

                $datosPres = [
                    'producto_id' => $p->id,
                    'unidad_medida_id' => $p->unidad_medida_id,
                    'nombre' => $nombrePres,
                    'nombre_presentacion' => $nombrePres,
                    'unidades_por_paquete' => $unidadesPres,
                    'factor_conversion' => $unidadesPres,
                    'codigo_barras' => $codBarras !== '' ? $codBarras : null,
                    'precio_paquete_usd' => $paqueteUsd,
                    'precio_unitario_usd' => $unitarioUsd,
                    'precio_venta_sugerido' => $paqueteUsd,
                    'es_principal' => (bool) ($pm['es_principal'] ?? false),
                    'activo' => (bool) ($pm['activo'] ?? true),
                ];

                if (!empty($pm['id'])) {
                    $presModel = \App\Models\ProductoPresentacion::where('producto_id', $p->id)->find($pm['id']);
                    if ($presModel) {
                        $presModel->update($datosPres);
                        $idsConservados[] = $presModel->id;
                        continue;
                    }
                }

                $nuevaPres = \App\Models\ProductoPresentacion::create($datosPres);
                $idsConservados[] = $nuevaPres->id;
            }
            \App\Models\ProductoPresentacion::where('producto_id', $p->id)->whereNotIn('id', $idsConservados)->delete();

            BitacoraAuditoria::create([
                'usuario_id' => Auth::id(),
                'modulo' => 'PRODUCTOS',
                'accion' => $accion,
                'tabla' => 'productos',
                'registro_id' => $p->id,
                'datos_nuevos' => [
                    'nombre' => $p->nombre,
                    'precio_base' => $p->precio_venta_base,
                    'costo' => $p->costo_promedio,
                ],
                'direccion_ip' => request()->ip(),
                'agente_usuario' => request()->userAgent(),
            ]);
        });

        $this->mostrarModal = false;
        $this->dispatch('alerta', ['tipo' => 'success', 'mensaje' => $mensaje]);
    }

    public function alternarEstado(int $id): void
    {
        $p = Producto::findOrFail($id);
        $p->activo = !$p->activo;
        $p->save();

        $this->dispatch('alerta', [
            'tipo' => 'info',
            'mensaje' => "Estado de '{$p->nombre}': " . ($p->activo ? 'ACTIVO' : 'INACTIVO'),
        ]);
    }

    public function render()
    {
        $query = Producto::select([
                'id', 'codigo_barras', 'codigo_interno', 'nombre', 
                'categoria_id', 'unidad_medida_id', 'tipo_producto', 
                'estacion_preparacion', 'unidad_receta', 'rendimiento_porciones', 'tipo_costeo', 
                'costo_promedio', 'ultimo_costo', 'precio_venta_base', 
                'alicuota_iva', 'es_pesable', 'es_combo', 'unidades_por_caja', 
                'stock_minimo', 'stock_maximo', 'imagen_url', 'activo'
            ])
            ->with([
                'categoria:id,nombre',
                'unidadMedida:id,nombre,abreviatura',
                'existencias:id,producto_id,deposito_id,cantidad_disponible',
                'presentaciones:id,producto_id,nombre,codigo_barras,unidades_por_paquete,precio_venta_sugerido,activo',
                'componentesCombo:id,producto_combo_id,producto_componente_id,cantidad',
                'componentesCombo.componente:id,nombre,codigo_interno',
            ]);

        if (trim($this->busqueda) !== '') {
            $query->where(function ($q) {
                $q->whereLike('nombre', '%' . $this->busqueda . '%', caseSensitive: false)
                  ->orWhereLike('codigo_interno', '%' . $this->busqueda . '%', caseSensitive: false)
                  ->orWhereLike('codigo_barras', '%' . $this->busqueda . '%', caseSensitive: false);
            });
        }

        if ($this->filtroCategoria !== '') {
            $query->where('categoria_id', $this->filtroCategoria);
        }

        return view('livewire.admin.gestion-productos', [
            'productos' => $query->orderBy('id', 'desc')->paginate(10),
            'categorias' => Categoria::select(['id', 'nombre', 'activo'])->where('activo', true)->orderBy('nombre')->get(),
            'unidades' => UnidadMedida::select(['id', 'nombre', 'abreviatura'])->orderBy('nombre')->get(),
            'depositos' => Deposito::select(['id', 'nombre', 'codigo', 'es_principal', 'activo'])->where('activo', true)->orderBy('nombre')->get(),
        ]);
    }
}
