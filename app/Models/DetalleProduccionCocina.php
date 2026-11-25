<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleProduccionCocina extends Model
{
    use HasFactory;

    protected $table = 'detalles_produccion_cocina';

    protected $fillable = [
        'produccion_cocina_id',
        'insumo_id',
        'cantidad_sugerida',
        'cantidad_consumida',
        'costo_unitario',
        'subtotal_costo',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_sugerida' => 'decimal:4',
            'cantidad_consumida' => 'decimal:4',
            'costo_unitario' => 'decimal:4',
            'subtotal_costo' => 'decimal:4',
            'produccion_cocina_id' => 'integer',
            'insumo_id' => 'integer',
        ];
    }

    public function produccion(): BelongsTo
    {
        return $this->belongsTo(ProduccionCocina::class, 'produccion_cocina_id');
    }

    public function insumo(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'insumo_id');
    }
}
