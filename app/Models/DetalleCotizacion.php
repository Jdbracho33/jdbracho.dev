<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleCotizacion extends Model
{
    use HasFactory;

    protected $table = 'detalles_cotizacion';

    protected $fillable = [
        'cotizacion_id',
        'producto_id',
        'producto_presentacion_id',
        'es_venta_mayor',
        'es_combo',
        'unidad_medida_id',
        'cantidad',
        'factor_conversion',
        'precio_unitario_moneda_base',
        'precio_unitario_moneda_referencia',
        'precio_unitario',
        'descuento',
        'alicuota_iva',
        'monto_iva',
        'subtotal',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'es_venta_mayor' => 'boolean',
            'es_combo' => 'boolean',
            'cantidad' => 'decimal:4',
            'factor_conversion' => 'decimal:4',
            'precio_unitario_moneda_base' => 'decimal:4',
            'precio_unitario_moneda_referencia' => 'decimal:4',
            'precio_unitario' => 'decimal:4',
            'descuento' => 'decimal:2',
            'alicuota_iva' => 'decimal:2',
            'monto_iva' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function cotizacion(): BelongsTo
    {
        return $this->belongsTo(Cotizacion::class, 'cotizacion_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function presentacion(): BelongsTo
    {
        return $this->belongsTo(ProductoPresentacion::class, 'producto_presentacion_id');
    }

    public function unidadMedida(): BelongsTo
    {
        return $this->belongsTo(UnidadMedida::class, 'unidad_medida_id');
    }
}
