<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductoComboItem extends Model
{
    use HasFactory;

    protected $table = 'producto_combo_items';

    protected $fillable = [
        'producto_combo_id',
        'producto_componente_id',
        'cantidad',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:4',
        ];
    }

    public function combo(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_combo_id');
    }

    public function componente(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_componente_id');
    }
}
