<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleMovimientoInventario extends Model
{
    use HasFactory;

    protected $table = 'detalles_movimiento_inventario';

    protected $fillable = [
        'movimiento_inventario_id',
        'producto_id',
        'unidad_medida_id',
        'cantidad',
        'cantidad_base',
        'costo_unitario',
        'subtotal_costo',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:4',
            'cantidad_base' => 'decimal:4',
            'costo_unitario' => 'decimal:4',
            'subtotal_costo' => 'decimal:4',
        ];
    }

    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(MovimientoInventario::class, 'movimiento_inventario_id');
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
