<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductoPresentacion extends Model
{
    use HasFactory;

    protected $table = 'producto_presentaciones';

    protected $fillable = [
        'producto_id',
        'unidad_medida_id',
        'nombre',
        'nombre_presentacion',
        'codigo_barras',
        'unidades_por_paquete',
        'factor_conversion',
        'precio_paquete_usd',
        'precio_unitario_usd',
        'precio_venta_sugerido',
        'es_principal',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'unidades_por_paquete' => 'decimal:4',
            'factor_conversion' => 'decimal:4',
            'precio_paquete_usd' => 'decimal:4',
            'precio_unitario_usd' => 'decimal:4',
            'precio_venta_sugerido' => 'decimal:4',
            'es_principal' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function unidadMedida(): BelongsTo
    {
        return $this->belongsTo(UnidadMedida::class, 'unidad_medida_id');
    }

    /**
     * Nombre descriptivo de la presentación
     */
    protected function nombre(): Attribute
    {
        return Attribute::make(
            get: fn ($val) => $val ?: ($this->attributes['nombre_presentacion'] ?? 'Paquete Mayorista'),
            set: fn ($val) => [
                'nombre' => $val,
                'nombre_presentacion' => $val,
            ]
        );
    }

    /**
     * Unidades o factor de conversión
     */
    protected function unidadesPorPaquete(): Attribute
    {
        return Attribute::make(
            get: function ($val) {
                $v = (float) $val;
                if ($v > 0) return $v;
                $fc = (float) ($this->attributes['factor_conversion'] ?? 1.0);
                return $fc > 0 ? $fc : 1.0;
            },
            set: fn ($val) => [
                'unidades_por_paquete' => $val,
                'factor_conversion' => $val,
            ]
        );
    }

    /**
     * Precio del paquete en USD
     */
    protected function precioPaqueteUsd(): Attribute
    {
        return Attribute::make(
            get: function ($val) {
                $v = (float) $val;
                if ($v > 0) return $v;
                return (float) ($this->attributes['precio_venta_sugerido'] ?? 0.0);
            },
            set: fn ($val) => [
                'precio_paquete_usd' => $val,
                'precio_venta_sugerido' => $val,
            ]
        );
    }

    /**
     * Precio unitario dentro del paquete
     */
    protected function precioUnitarioUsd(): Attribute
    {
        return Attribute::make(
            get: function ($val) {
                $v = (float) $val;
                if ($v > 0) return $v;
                $unidades = (float) $this->unidades_por_paquete;
                $paquete = (float) $this->precio_paquete_usd;
                return $unidades > 0 ? round($paquete / $unidades, 4) : 0.0;
            }
        );
    }

    /**
     * Porcentaje de ahorro respecto al precio detal del producto
     */
    public function obtenerPorcentajeAhorro(): float
    {
        $precioDetal = (float) ($this->producto?->precio_venta_base ?? 0);
        $precioUnitMayor = (float) $this->precio_unitario_usd;

        if ($precioDetal <= 0 || $precioUnitMayor >= $precioDetal) {
            return 0.0;
        }

        return round((($precioDetal - $precioUnitMayor) / $precioDetal) * 100, 1);
    }
}
