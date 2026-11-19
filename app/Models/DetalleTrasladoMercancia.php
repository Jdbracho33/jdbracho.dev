<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleTrasladoMercancia extends Model
{
    use HasFactory;

    protected $table = 'detalles_traslado_mercancia';

    protected $fillable = [
        'traslado_mercancia_id',
        'producto_id',
        'cantidad_despachada',
        'cantidad_recibida',
        'costo_unitario',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_despachada' => 'decimal:4',
            'cantidad_recibida' => 'decimal:4',
            'costo_unitario' => 'decimal:4',
        ];
    }

    public function traslado(): BelongsTo
    {
        return $this->belongsTo(TrasladoMercancia::class, 'traslado_mercancia_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }
}
