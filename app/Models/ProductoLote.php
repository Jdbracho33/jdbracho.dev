<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductoLote extends Model
{
    use HasFactory;

    protected $table = 'producto_lotes';

    protected $fillable = [
        'producto_id',
        'deposito_id',
        'numero_lote',
        'fecha_fabricacion',
        'fecha_vencimiento',
        'cantidad_inicial',
        'cantidad_disponible',
        'costo_unitario',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_fabricacion' => 'date',
            'fecha_vencimiento' => 'date',
            'cantidad_inicial' => 'decimal:4',
            'cantidad_disponible' => 'decimal:4',
            'costo_unitario' => 'decimal:4',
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

    /**
     * Scope FEFO: Primeros en vencer, primeros en salir
     */
    public function scopeFefo($query)
    {
        return $query->where('cantidad_disponible', '>', 0)
            ->where('estado', '!=', 'VENCIDO')
            ->orderBy('fecha_vencimiento', 'asc');
    }

    public function diasParaVencer(): int
    {
        return (int) now()->diffInDays($this->fecha_vencimiento, false);
    }

    public function nivelAlertaVencimiento(): string
    {
        $dias = $this->diasParaVencer();
        if ($dias <= 0) {
            return 'VENCIDO';
        }
        if ($dias <= 30) {
            return 'CRITICO_30_DIAS';
        }
        if ($dias <= 60) {
            return 'ALERTA_60_DIAS';
        }
        if ($dias <= 90) {
            return 'PREVENCION_90_DIAS';
        }
        return 'OPTIMO';
    }
}
