<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleTomaInventario extends Model
{
    use HasFactory;

    protected $table = 'detalles_toma_inventario';

    protected $fillable = [
        'toma_inventario_id',
        'producto_id',
        'stock_teorico',
        'conteo_fisico',
        'diferencia',
        'costo_unitario',
        'impacto_financiero',
    ];

    protected function casts(): array
    {
        return [
            'stock_teorico' => 'decimal:4',
            'conteo_fisico' => 'decimal:4',
            'diferencia' => 'decimal:4',
            'costo_unitario' => 'decimal:4',
            'impacto_financiero' => 'decimal:2',
        ];
    }

    public function tomaInventario(): BelongsTo
    {
        return $this->belongsTo(TomaInventario::class, 'toma_inventario_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }
}
