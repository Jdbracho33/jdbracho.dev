<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comanda extends Model
{
    use HasFactory;

    public const ESTADO_ABIERTA = 'ABIERTA';
    public const ESTADO_PRECUENTA = 'PRECUENTA';
    public const ESTADO_FACTURADA = 'FACTURADA';
    public const ESTADO_ANULADA = 'ANULADA';
    public const ESTADO_EN_PREPARACION = 'EN_PREPARACION';
    public const ESTADO_LISTA = 'LISTA';
    public const ESTADO_CANCELADA = 'ANULADA';

    public const TIPO_MESA = 'MESA';
    public const TIPO_BARRA = 'BARRA';
    public const TIPO_DELIVERY = 'DELIVERY';
    public const TIPO_LLEVAR = 'LLEVAR';

    protected $table = 'comandas';

    protected $fillable = [
        'numero_comanda',
        'mesa_id',
        'mesonero_id',
        'cliente_id',
        'comensales',
        'estado',
        'factura_id',
        'subtotal_usd',
        'monto_servicio_usd',
        'total_usd',
        'observaciones',
        'abierta_at',
        'cerrada_at',
    ];

    protected function casts(): array
    {
        return [
            'comensales' => 'integer',
            'subtotal_usd' => 'decimal:4',
            'monto_servicio_usd' => 'decimal:4',
            'total_usd' => 'decimal:4',
            'abierta_at' => 'datetime',
            'cerrada_at' => 'datetime',
        ];
    }

    public function mesa(): BelongsTo
    {
        return $this->belongsTo(Mesa::class, 'mesa_id');
    }

    public function mesonero(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'mesonero_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function factura(): BelongsTo
    {
        return $this->belongsTo(Factura::class, 'factura_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleComanda::class, 'comanda_id');
    }

    public function esAbierta(): bool
    {
        return $this->estado === self::ESTADO_ABIERTA;
    }

    public function esPrecuenta(): bool
    {
        return $this->estado === self::ESTADO_PRECUENTA;
    }

    public function esFacturada(): bool
    {
        return $this->estado === self::ESTADO_FACTURADA;
    }

    public function esAnulada(): bool
    {
        return $this->estado === self::ESTADO_ANULADA;
    }

    public function estaAbierta(): bool
    {
        return $this->esAbierta();
    }

    public function estaFacturada(): bool
    {
        return $this->esFacturada();
    }

    public function minutosTranscurridos(): int
    {
        return $this->duracionEnMinutos();
    }

    public function semaforoTiempoAlerta(): string
    {
        $min = $this->minutosTranscurridos();
        if ($min >= 20) {
            return 'rojo';
        }
        if ($min >= 10) {
            return 'amarillo';
        }
        return 'verde';
    }

    /**
     * Tiempo transcurrido en minutos desde la apertura de la comanda
     */
    public function duracionEnMinutos(): int
    {
        $inicio = $this->abierta_at ?? $this->created_at ?? now();
        $fin = $this->cerrada_at ?? now();
        return (int) $inicio->diffInMinutes($fin);
    }

    /**
     * Recalcula y persiste los montos consolidados de la comanda
     */
    public function recalcularTotales(float $porcentajeServicio = 0.0): void
    {
        $subtotal = 0.0;
        foreach ($this->detalles()->where('estado_preparacion', '!=', DetalleComanda::ESTADO_ANULADO)->get() as $item) {
            $subtotal += (float) $item->subtotal_usd;
        }

        $servicio = $porcentajeServicio > 0 ? round($subtotal * ($porcentajeServicio / 100), 4) : 0.0;
        $total = round($subtotal + $servicio, 4);

        $this->update([
            'subtotal_usd' => $subtotal,
            'monto_servicio_usd' => $servicio,
            'total_usd' => $total,
        ]);
    }
}
