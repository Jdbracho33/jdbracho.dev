<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Producto extends Model
{
    use HasFactory, Auditable;

    public const TIPO_SIMPLE = 'SIMPLE';
    public const TIPO_COMBO = 'COMBO';
    public const TIPO_RECETA = 'RECETA';
    public const TIPO_INSUMO = 'INSUMO';

    public const ESTACION_NINGUNA = 'NINGUNA';
    public const ESTACION_COCINA = 'COCINA';
    public const ESTACION_BARRA = 'BARRA';

    public const UNIDAD_RECETA_UNIDAD = 'UNIDAD';
    public const UNIDAD_RECETA_GRAMO = 'GRAMO';
    public const UNIDAD_RECETA_MILILITRO = 'MILILITRO';

    protected $table = 'productos';

    protected $fillable = [
        'codigo_barras',
        'codigo_interno',
        'nombre',
        'descripcion',
        'categoria_id',
        'unidad_medida_id',
        'tipo_costeo',
        'costo_promedio',
        'ultimo_costo',
        'precio_venta_base',
        'alicuota_iva',
        'stock_minimo',
        'stock_maximo',
        'imagen_url',
        'cuenta_inventario_codigo',
        'cuenta_costo_codigo',
        'cuenta_venta_codigo',
        'es_pesable',
        'es_combo',
        'tipo_producto',
        'estacion_preparacion',
        'unidad_receta',
        'rendimiento_porciones',
        'unidades_por_caja',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'costo_promedio' => 'decimal:4',
            'ultimo_costo' => 'decimal:4',
            'precio_venta_base' => 'decimal:4',
            'alicuota_iva' => 'decimal:2',
            'stock_minimo' => 'decimal:2',
            'stock_maximo' => 'decimal:2',
            'es_pesable' => 'boolean',
            'es_combo' => 'boolean',
            'rendimiento_porciones' => 'decimal:2',
            'unidades_por_caja' => 'decimal:4',
            'activo' => 'boolean',
        ];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    public function unidadMedida(): BelongsTo
    {
        return $this->belongsTo(UnidadMedida::class, 'unidad_medida_id');
    }

    public function existencias(): HasMany
    {
        return $this->hasMany(InventarioDeposito::class, 'producto_id');
    }

    public function detallesFactura(): HasMany
    {
        return $this->hasMany(DetalleFactura::class, 'producto_id');
    }

    public function detallesCompra(): HasMany
    {
        return $this->hasMany(DetalleCompra::class, 'producto_id');
    }

    public function detallesMovimientosInventario(): HasMany
    {
        return $this->hasMany(DetalleMovimientoInventario::class, 'producto_id');
    }

    protected static function booted(): void
    {
        static::deleting(function (Producto $producto) {
            if ($producto->detallesFactura()->exists() 
                || $producto->detallesCompra()->exists() 
                || $producto->detallesMovimientosInventario()->exists()) {
                throw new \Exception("No se puede eliminar el producto '{$producto->nombre}' porque posee movimientos históricos registrados en el sistema (facturas, compras o kárdex). Debe desactivarlo en su lugar para preservar la integridad contable y fiscal.");
            }
        });
    }

    public function lotes(): HasMany
    {
        return $this->hasMany(ProductoLote::class, 'producto_id');
    }

    public function seriales(): HasMany
    {
        return $this->hasMany(ProductoSerial::class, 'producto_id');
    }

    /**
     * Componentes de este combo (producto_combo_items)
     */
    public function componentesCombo(): HasMany
    {
        return $this->hasMany(ProductoComboItem::class, 'producto_combo_id');
    }

    /**
     * Combos donde este producto es un componente
     */
    public function combosDondePertenece(): HasMany
    {
        return $this->hasMany(ProductoComboItem::class, 'producto_componente_id');
    }

    /**
     * Relación heredada para compatibilidad (producto_combos)
     */
    public function combos(): HasMany
    {
        return $this->hasMany(ProductoCombo::class, 'producto_padre_id');
    }

    public function componentesPadre(): HasMany
    {
        return $this->hasMany(ProductoCombo::class, 'producto_componente_id');
    }

    /**
     * Presentaciones mayoristas / multi-unidad
     */
    public function presentaciones(): HasMany
    {
        return $this->hasMany(ProductoPresentacion::class, 'producto_id');
    }

    /**
     * Presentación mayorista principal
     */
    public function presentacionMayorPrincipal(): HasOne
    {
        return $this->hasOne(ProductoPresentacion::class, 'producto_id')
            ->where('es_principal', true)
            ->where('activo', true);
    }

    /**
     * Determina si el producto es un combo o kit
     */
    public function esCombo(): bool
    {
        if ($this->es_combo) {
            return true;
        }

        if ($this->relationLoaded('componentesCombo')) {
            if ($this->componentesCombo->isNotEmpty()) {
                return true;
            }
        } elseif ($this->exists && $this->componentesCombo()->exists()) {
            return true;
        }

        if ($this->relationLoaded('combos')) {
            return $this->combos->isNotEmpty();
        }

        return $this->exists ? $this->combos()->exists() : false;
    }

    /**
     * Ingredientes de este plato / producto tipo receta
     */
    public function receta(): HasMany
    {
        return $this->hasMany(ProductoReceta::class, 'producto_padre_id');
    }

    /**
     * Recetas donde este producto participa como insumo
     */
    public function recetasDondeEsInsumo(): HasMany
    {
        return $this->hasMany(ProductoReceta::class, 'insumo_id');
    }

    /**
     * Indica si el producto es una receta/plato gastronómico
     */
    public function esReceta(): bool
    {
        return $this->tipo_producto === self::TIPO_RECETA;
    }

    /**
     * Indica si el producto es un insumo o ingrediente crudo
     */
    public function esInsumo(): bool
    {
        return $this->tipo_producto === self::TIPO_INSUMO;
    }

    /**
     * Historial de órdenes de producción de cocina registradas para este plato
     */
    public function produccionesCocina(): HasMany
    {
        return $this->hasMany(ProduccionCocina::class, 'producto_id');
    }

    /**
     * Calcula en tiempo real el costo teórico total de la formulación/lote de la receta
     */
    public function costoTeoricoLoteReceta(): float
    {
        if (!$this->esReceta()) {
            return (float) $this->costo_promedio;
        }

        if (!$this->exists && !$this->relationLoaded('receta')) {
            return (float) $this->costo_promedio;
        }

        $costoTotal = 0.0;
        try {
            $items = $this->relationLoaded('receta') ? $this->receta : $this->receta()->with('insumo')->get();

            foreach ($items as $item) {
                $costoTotal += $item->costoTeorico();
            }
        } catch (\Throwable $e) {
            return (float) $this->costo_promedio;
        }

        return round($costoTotal, 4);
    }

    /**
     * Calcula en tiempo real el costo teórico unitario por porción/plato (costo lote / rendimiento)
     */
    public function calcularCostoTeoricoReceta(): float
    {
        $costoLote = $this->costoTeoricoLoteReceta();
        $rendimiento = (float) ($this->rendimiento_porciones > 0 ? $this->rendimiento_porciones : 1.0);

        return round($costoLote / $rendimiento, 4);
    }

    /**
     * Stock Total sumando todos los depósitos
     */
    protected function stockTotal(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->existencias->sum('cantidad_disponible')
        );
    }

    /**
     * Obtener stock disponible en un depósito específico
     */
    public function stockEnDeposito(int $depositoId): float
    {
        return (float) ($this->existencias->where('deposito_id', $depositoId)->first()?->cantidad_disponible ?? 0);
    }

    /**
     * Obtener el stock disponible considerando si es un combo (stock virtual armable) o producto simple
     */
    public function obtenerStockDisponibleEnDeposito(int $depositoId): float
    {
        if (!$this->esCombo()) {
            return $this->stockEnDeposito($depositoId);
        }

        if (!$this->exists && !$this->relationLoaded('componentesCombo') && !$this->relationLoaded('combos')) {
            return 0.0;
        }

        // Si es combo, calcular el stock virtual armable a partir del stock de sus componentes
        $componentes = $this->relationLoaded('componentesCombo')
            ? $this->componentesCombo
            : ($this->exists ? $this->componentesCombo()->with('componente.existencias')->get() : collect());

        if ($componentes->isNotEmpty()) {
            $minArmables = null;
            foreach ($componentes as $item) {
                $cantRequerida = (float) $item->cantidad;
                if ($cantRequerida <= 0) continue;
                $stockComp = $item->componente ? (float) $item->componente->stockEnDeposito($depositoId) : 0.0;
                $armables = floor($stockComp / $cantRequerida);
                $minArmables = is_null($minArmables) ? $armables : min($minArmables, $armables);
            }
            return (float) max(0, $minArmables ?? 0);
        }

        // Compatibilidad con tabla producto_combos
        $combosLegacy = $this->relationLoaded('combos')
            ? $this->combos
            : ($this->exists ? $this->combos()->with('productoComponente.existencias')->get() : collect());

        if ($combosLegacy->isNotEmpty()) {
            $minArmables = null;
            foreach ($combosLegacy as $item) {
                $cantRequerida = (float) $item->cantidad_requerida;
                if ($cantRequerida <= 0) continue;
                $stockComp = $item->productoComponente ? (float) $item->productoComponente->stockEnDeposito($depositoId) : 0.0;
                $armables = floor($stockComp / $cantRequerida);
                $minArmables = is_null($minArmables) ? $armables : min($minArmables, $armables);
            }
            return (float) max(0, $minArmables ?? 0);
        }

        return 0.0;
    }

    /**
     * Recalcular el costo unitario de un combo sumando los costos de reposición de sus componentes
     */
    public function recalcularCostoCombo(): float
    {
        if (!$this->esCombo()) {
            return (float) $this->costo_promedio;
        }

        if (!$this->exists && !$this->relationLoaded('componentesCombo') && !$this->relationLoaded('combos')) {
            return (float) $this->costo_promedio;
        }

        $costoAcumulado = 0.0;
        $componentes = $this->relationLoaded('componentesCombo')
            ? $this->componentesCombo
            : ($this->exists ? $this->componentesCombo()->with('componente')->get() : collect());

        if ($componentes->isNotEmpty()) {
            foreach ($componentes as $item) {
                $costoComp = (float) ($item->componente?->costo_promedio ?? 0.0);
                $costoAcumulado += round($costoComp * (float) $item->cantidad, 4);
            }
        } else {
            $combosLegacy = $this->relationLoaded('combos')
                ? $this->combos
                : ($this->exists ? $this->combos()->with('productoComponente')->get() : collect());

            foreach ($combosLegacy as $item) {
                $costoComp = (float) ($item->productoComponente?->costo_promedio ?? 0.0);
                $costoAcumulado += round($costoComp * (float) $item->cantidad_requerida, 4);
            }
        }

        $costoAcumulado = round($costoAcumulado, 4);
        $this->costo_promedio = $costoAcumulado;
        $this->ultimo_costo = $costoAcumulado;

        if ($this->exists) {
            $this->save();
        }

        return $costoAcumulado;
    }

    /**
     * Desglose completo de inventario en toda la red de sucursales / depósitos
     */
    public function stockEnSucursales(?int $depositoLocalId = null): \Illuminate\Support\Collection
    {
        $depositoLocalId = $depositoLocalId ?? 1;
        $sucursales = Deposito::sucursalesActivas();
        
        $existenciasMap = $this->existencias->keyBy('deposito_id');

        return $sucursales->map(function ($sucursal) use ($existenciasMap, $depositoLocalId) {
            $inv = $existenciasMap->get($sucursal->id);
            $disponible = (float) ($inv?->cantidad_disponible ?? 0.0);
            $reservado = (float) ($inv?->cantidad_reservada ?? 0.0);
            $minimo = (float) ($this->stock_minimo ?? 5.0);

            $estado = 'AGOTADO';
            if ($disponible > $minimo) {
                $estado = 'DISPONIBLE';
            } elseif ($disponible > 0) {
                $estado = 'BAJO';
            }

            return [
                'deposito_id' => $sucursal->id,
                'codigo' => $sucursal->codigo,
                'nombre' => $sucursal->nombre,
                'ubicacion' => $sucursal->ubicacion,
                'telefono' => $sucursal->telefono,
                'direccion' => $sucursal->direccion,
                'ciudad' => $sucursal->ciudad,
                'es_principal' => (bool) $sucursal->es_principal,
                'es_actual' => ($sucursal->id === $depositoLocalId),
                'cantidad_disponible' => $disponible,
                'cantidad_reservada' => $reservado,
                'estado_stock' => $estado,
            ];
        });
    }

    /**
     * Obtener exclusivamente el stock en las sucursales externas (excluyendo la tienda local actual)
     */
    public function stockEnSucursalesExternas(int $depositoLocalId): \Illuminate\Support\Collection
    {
        return $this->stockEnSucursales($depositoLocalId)
            ->filter(fn ($item) => $item['deposito_id'] !== $depositoLocalId)
            ->values();
    }

    /**
     * Total de sucursales externas que cuentan con stock disponible (> 0)
     */
    public function totalSucursalesExternasConStock(int $depositoLocalId): int
    {
        return $this->stockEnSucursalesExternas($depositoLocalId)
            ->where('cantidad_disponible', '>', 0)
            ->count();
    }

    /**
     * Cantidad total acumulada en todas las sucursales externas
     */
    public function stockTotalSucursalesExternas(int $depositoLocalId): float
    {
        return (float) $this->stockEnSucursalesExternas($depositoLocalId)->sum('cantidad_disponible');
    }

    /**
     * Calcular precio en moneda base a partir de la tasa de cambio:
     * - Productos estándar: redondeo a 2 decimales (00.00)
     * - Productos por peso: redondeo a 4 decimales (0.0000)
     */
    public function precioEnMonedaLocal(float $tasaCambio): float
    {
        $decimales = $this->es_pesable ? 4 : 2;
        return round($this->precio_venta_base * $tasaCambio, $decimales);
    }

    /**
     * Determina si el producto se vende por peso (pesable / fracciones de kg o gramos).
     */
    public function getEsPesableAttribute($value): bool
    {
        if ($value !== null) {
            return (bool) $value;
        }

        if ($this->relationLoaded('unidadMedida') && $this->unidadMedida) {
            return (bool) $this->unidadMedida->es_pesable;
        }

        return false;
    }

    /**
     * Obtiene el contenido o total que trae la caja o bulto (por defecto 1.0 si no se especificó).
     */
    public function getUnidadesPorCajaAttribute($value): float
    {
        $val = (float) $value;
        return $val > 0 ? $val : 1.0;
    }

    /**
     * Formatear cualquier monto de precio según la naturaleza del producto:
     * - Productos regulares: '00.00' (2 decimales)
     * - Productos por peso: '00.0000' (4 decimales)
     */
    public function formatearPrecio(float $monto): string
    {
        $decimales = $this->es_pesable ? 4 : 2;
        return number_format($monto, $decimales);
    }

    /**
     * Retorna la cantidad de decimales requerida para precios.
     */
    public function getDecimalesPrecioAttribute(): int
    {
        return $this->es_pesable ? 4 : 2;
    }

    /**
     * Retorna la cantidad de decimales requerida para cantidades (4 para peso, 0 para unidades enteras).
     */
    public function getDecimalesCantidadAttribute(): int
    {
        return $this->es_pesable ? 4 : 0;
    }

    /**
     * Scope para productos activos
     */
    public function scopeActivo(Builder $query): void
    {
        $query->where('activo', true);
    }

    /**
     * Scope para alertas de stock bajo (compatible nativamente con MySQL, SQLite y PostgreSQL)
     */
    public function scopeAlertaStockMinimo(Builder $query): void
    {
        $query->whereRaw('COALESCE((SELECT SUM(cantidad_disponible) FROM inventario_depositos WHERE inventario_depositos.producto_id = productos.id), 0) <= productos.stock_minimo')
              ->where('stock_minimo', '>', 0);
    }
}
