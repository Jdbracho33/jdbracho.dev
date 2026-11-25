<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProduccionCocina extends Model
{
    use HasFactory, Auditable;

    protected $table = 'producciones_cocina';

    protected $fillable = [
        'correlativo',
        'producto_id',
        'deposito_id',
        'cocinero_id',
        'porciones_producidas',
        'costo_total',
        'costo_unitario',
        'fecha',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'porciones_producidas' => 'decimal:2',
            'costo_total' => 'decimal:4',
            'costo_unitario' => 'decimal:4',
            'fecha' => 'datetime',
            'producto_id' => 'integer',
            'deposito_id' => 'integer',
            'cocinero_id' => 'integer',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function deposito(): BelongsTo
    {
        return $this->belongsTo(Deposito::class, 'deposito_id');
    }

    public function cocinero(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'cocinero_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleProduccionCocina::class, 'produccion_cocina_id');
    }
}
