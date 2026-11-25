<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductoReceta extends Model
{
    use HasFactory;

    protected $table = 'producto_recetas';

    protected $fillable = [
        'producto_padre_id',
        'insumo_id',
        'cantidad_requerida',
        'merma_porcentaje',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_requerida' => 'decimal:4',
            'merma_porcentaje' => 'decimal:2',
        ];
    }

    /**
     * Plato o producto compuesto principal
     */
    public function productoPadre(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_padre_id');
    }

    /**
     * Insumo o ingrediente que conforma la receta
     */
    public function insumo(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'insumo_id');
    }

    /**
     * Calcula la cantidad efectiva de insumo a descontar incorporando el factor de merma.
     * Ejemplo: 100g de carne con 10% de merma requiere descontar 110g de inventario crudo.
     */
    public function cantidadConMerma(): float
    {
        $cant = (float) $this->cantidad_requerida;
        $merma = (float) $this->merma_porcentaje;

        if ($merma <= 0) {
            return $cant;
        }

        return round($cant * (1 + ($merma / 100)), 4);
    }

    /**
     * Calcula la cantidad efectiva de insumo por porción individual considerando el rendimiento de la receta.
     */
    public function cantidadPorPorcion(?float $rendimiento = null): float
    {
        $rend = $rendimiento ?? (float) ($this->productoPadre?->rendimiento_porciones > 0 ? $this->productoPadre->rendimiento_porciones : 1.0);
        return round($this->cantidadConMerma() / max(0.0001, $rend), 4);
    }

    /**
     * Calcula el costo teórico que aporta este insumo a la receta
     */
    public function costoTeorico(): float
    {
        $costoInsumo = (float) ($this->insumo?->costo_promedio ?? 0.0);
        return round($this->cantidadConMerma() * $costoInsumo, 4);
    }
}
