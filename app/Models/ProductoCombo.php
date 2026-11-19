<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductoCombo extends Model
{
    use HasFactory;

    protected $table = 'producto_combos';

    protected $fillable = [
        'producto_padre_id',
        'producto_componente_id',
        'cantidad_requerida',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_requerida' => 'decimal:4',
        ];
    }

    public function productoPadre(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_padre_id');
    }

    public function productoComponente(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_componente_id');
    }
}
