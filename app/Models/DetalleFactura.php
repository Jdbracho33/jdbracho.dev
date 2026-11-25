<?php

namespace App\Models;

use App\Traits\InmutableFinanciero;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleFactura extends Model
{
    use HasFactory, InmutableFinanciero;

    protected $table = 'detalles_factura';

    protected $fillable = [
        'factura_id',
        'producto_id',
        'producto_presentacion_id',
        'es_venta_mayor',
        'es_combo',
        'unidad_medida_id',
        'factor_conversion',
        'cantidad',
        'precio_unitario',
        'precio_unitario_moneda_base',
        'precio_unitario_moneda_ref',
        'costo_unitario',
        'costo_unitario_momento',
        'alicuota_iva',
        'porcentaje_iva',
        'tasa_cambio_momento',
        'es_suntuario',
        'alicuota_adicional_suntuario',
        'monto_iva_suntuario',
        'monto_iva',
        'subtotal',
        'subtotal_ref',
        'total',
        'total_ref',
    ];

    protected function casts(): array
    {
        return [
            'es_venta_mayor' => 'boolean',
            'es_combo' => 'boolean',
            'factor_conversion' => 'decimal:4',
            'cantidad' => 'decimal:4',
            'precio_unitario' => 'decimal:4',
            'precio_unitario_moneda_base' => 'decimal:4',
            'precio_unitario_moneda_ref' => 'decimal:4',
            'costo_unitario' => 'decimal:4',
            'costo_unitario_momento' => 'decimal:4',
            'alicuota_iva' => 'decimal:2',
            'porcentaje_iva' => 'decimal:2',
            'tasa_cambio_momento' => 'decimal:4',
            'es_suntuario' => 'boolean',
            'alicuota_adicional_suntuario' => 'decimal:2',
            'monto_iva_suntuario' => 'decimal:2',
            'monto_iva' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'subtotal_ref' => 'decimal:2',
            'total' => 'decimal:2',
            'total_ref' => 'decimal:2',
        ];
    }

    public function factura(): BelongsTo
    {
        return $this->belongsTo(Factura::class, 'factura_id');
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

    public function getNombreProductoAttribute(): string
    {
        return $this->producto?->nombre ?? 'Plato / Producto';
    }

    public function getObservacionesAttribute(): ?string
    {
        return $this->attributes['observaciones'] ?? null;
    }
}
