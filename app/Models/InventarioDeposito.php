<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventarioDeposito extends Model
{
    use HasFactory;

    protected $table = 'inventario_depositos';

    protected $fillable = [
        'producto_id',
        'deposito_id',
        'cantidad_disponible',
        'cantidad_reservada',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_disponible' => 'decimal:4',
            'cantidad_reservada' => 'decimal:4',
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
     * Obtener o crear de forma segura y libre de colisiones de índice único
     */
    public static function obtenerOCrear(int $productoId, int $depositoId, float $cantidadInicial = 0): self
    {
        $existente = self::where('producto_id', $productoId)
            ->where('deposito_id', $depositoId)
            ->first();

        if ($existente) {
            return $existente;
        }

        try {
            return self::create([
                'producto_id' => $productoId,
                'deposito_id' => $depositoId,
                'cantidad_disponible' => $cantidadInicial,
                'cantidad_reservada' => 0,
            ]);
        } catch (\Throwable $e) {
            return self::where('producto_id', $productoId)
                ->where('deposito_id', $depositoId)
                ->firstOrFail();
        }
    }
}
