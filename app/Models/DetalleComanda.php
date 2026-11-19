<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleComanda extends Model
{
    use HasFactory;

    public const ESTADO_PENDIENTE = 'PENDIENTE';
    public const ESTADO_PREPARANDO = 'PREPARANDO';
    public const ESTADO_LISTO = 'LISTO';
    public const ESTADO_ENTREGADO = 'ENTREGADO';
    public const ESTADO_ANULADO = 'ANULADO';

    public const ESTADO_EN_PREPARACION = self::ESTADO_PREPARANDO;
    public const ESTADO_CANCELADO = self::ESTADO_ANULADO;

    public const ESTACION_COCINA = 'COCINA';
    public const ESTACION_BARRA = 'BARRA';
    public const ESTACION_NINGUNA = 'NINGUNA';

    protected $table = 'detalle_comandas';

    protected $fillable = [
        'comanda_id',
        'producto_id',
        'ronda',
        'cantidad',
        'precio_unitario_usd',
        'subtotal_usd',
        'notas_cocina',
        'estacion',
        'estado_preparacion',
        'enviado_cocina_at',
        'listo_at',
    ];

    protected function casts(): array
    {
        return [
            'ronda' => 'integer',
            'cantidad' => 'decimal:4',
            'precio_unitario_usd' => 'decimal:4',
            'subtotal_usd' => 'decimal:4',
            'enviado_cocina_at' => 'datetime',
            'listo_at' => 'datetime',
        ];
    }

    public function comanda(): BelongsTo
    {
        return $this->belongsTo(Comanda::class, 'comanda_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    /**
     * Minutos que lleva este ítem esperando preparación en cocina o barra
     */
    public function tiempoEsperaMinutos(): int
    {
        $inicio = $this->enviado_cocina_at ?? $this->created_at ?? now();
        $fin = $this->listo_at ?? now();
        return (int) $inicio->diffInMinutes($fin);
    }

    /**
     * Semáforo de alerta visual para el Monitor de Cocina KDS
     */
    public function alertaDemora(): string
    {
        $min = $this->tiempoEsperaMinutos();
        if ($min >= 20) {
            return 'rojo'; // Demora crítica
        }
        if ($min >= 10) {
            return 'amarillo'; // Advertencia
        }
        return 'verde'; // En tiempo normal
    }

    public function estaPendiente(): bool
    {
        return $this->estado_preparacion === self::ESTADO_PENDIENTE;
    }

    public function estaEnPreparacion(): bool
    {
        return $this->estado_preparacion === self::ESTADO_PREPARANDO;
    }

    public function estaListo(): bool
    {
        return $this->estado_preparacion === self::ESTADO_LISTO;
    }

    public function estaEntregado(): bool
    {
        return $this->estado_preparacion === self::ESTADO_ENTREGADO;
    }

    public function marcarEnPreparacion(): void
    {
        $this->estado_preparacion = self::ESTADO_PREPARANDO;
        if ($this->exists) {
            $this->save();
        }
    }

    public function marcarListo(): void
    {
        $this->estado_preparacion = self::ESTADO_LISTO;
        $this->listo_at = now();
        if ($this->exists) {
            $this->save();
        }
    }

    public function marcarEntregado(): void
    {
        $this->estado_preparacion = self::ESTADO_ENTREGADO;
        if ($this->exists) {
            $this->save();
        }
    }

    public function minutosDesdeEnvio(): int
    {
        return $this->tiempoEsperaMinutos();
    }
}
