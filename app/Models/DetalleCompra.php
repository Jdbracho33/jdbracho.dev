<?php

namespace App\Models;

use App\Traits\InmutableFinanciero;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleCompra extends Model
{
    use HasFactory, InmutableFinanciero;

    protected $table = 'detalles_compra';

    protected $fillable = [
        'compra_id',
        'producto_id',
        'unidad_medida_id',
        'cantidad',
        'precio_unitario',
        'costo_unitario_momento',
        'alicuota_iva',
        'porcentaje_iva',
        'tasa_cambio_momento',
        'monto_iva',
        'subtotal',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:4',
            'precio_unitario' => 'decimal:4',
            'costo_unitario_momento' => 'decimal:4',
            'alicuota_iva' => 'decimal:2',
            'porcentaje_iva' => 'decimal:2',
            'tasa_cambio_momento' => 'decimal:4',
            'monto_iva' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'compra_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function unidadMedida(): BelongsTo
    {
        return $this->belongsTo(UnidadMedida::class, 'unidad_medida_id');
    }
}
