<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Mesa extends Model
{
    use HasFactory;

    public const ESTADO_LIBRE = 'LIBRE';
    public const ESTADO_OCUPADA = 'OCUPADA';
    public const ESTADO_POR_COBRAR = 'POR_COBRAR';
    public const ESTADO_RESERVADA = 'RESERVADA';

    protected $table = 'mesas';

    protected $fillable = [
        'zona_id',
        'codigo_nombre',
        'capacidad',
        'estado',
        'posicion_x',
        'posicion_y',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'capacidad' => 'integer',
            'posicion_x' => 'integer',
            'posicion_y' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(ZonaSalon::class, 'zona_id');
    }

    public function comandas(): HasMany
    {
        return $this->hasMany(Comanda::class, 'mesa_id');
    }

    /**
     * Comanda activa en curso (Abierta o en Precuenta)
     */
    public function comandaActiva(): HasOne
    {
        return $this->hasOne(Comanda::class, 'mesa_id')
            ->whereIn('estado', [Comanda::ESTADO_ABIERTA, Comanda::ESTADO_PRECUENTA])
            ->latest('id');
    }

    public function estaLibre(): bool
    {
        return $this->estado === self::ESTADO_LIBRE;
    }

    public function estaOcupada(): bool
    {
        return $this->estado === self::ESTADO_OCUPADA;
    }

    public function estaPorCobrar(): bool
    {
        return $this->estado === self::ESTADO_POR_COBRAR;
    }

    public function estaReservada(): bool
    {
        return $this->estado === self::ESTADO_RESERVADA;
    }

    public function liberar(): void
    {
        $this->estado = self::ESTADO_LIBRE;
        if ($this->exists) {
            $this->save();
        }
    }

    public function colorEstado(): string
    {
        return match ($this->estado) {
            self::ESTADO_LIBRE => 'emerald',
            self::ESTADO_OCUPADA => 'rose',
            self::ESTADO_POR_COBRAR => 'amber',
            self::ESTADO_RESERVADA => 'blue',
            default => 'slate',
        };
    }

    /**
     * Estilo visual según el semáforo operativo de salón
     */
    public function colorEstadoTailwind(): array
    {
        return match ($this->estado) {
            self::ESTADO_LIBRE => [
                'bg' => 'bg-emerald-950/40',
                'border' => 'border-emerald-500/60',
                'text' => 'text-emerald-400',
                'badge' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
                'label' => 'Libre',
            ],
            self::ESTADO_OCUPADA => [
                'bg' => 'bg-rose-950/40',
                'border' => 'border-rose-500/60',
                'text' => 'text-rose-400',
                'badge' => 'bg-rose-500/20 text-rose-300 border-rose-500/40',
                'label' => 'Ocupada',
            ],
            self::ESTADO_POR_COBRAR => [
                'bg' => 'bg-amber-950/40',
                'border' => 'border-amber-500/60',
                'text' => 'text-amber-400',
                'badge' => 'bg-amber-500/20 text-amber-300 border-amber-500/40',
                'label' => 'Por Cobrar',
            ],
            self::ESTADO_RESERVADA => [
                'bg' => 'bg-blue-950/40',
                'border' => 'border-blue-500/60',
                'text' => 'text-blue-400',
                'badge' => 'bg-blue-500/20 text-blue-300 border-blue-500/40',
                'label' => 'Reservada',
            ],
            default => [
                'bg' => 'bg-slate-900',
                'border' => 'border-slate-800',
                'text' => 'text-slate-400',
                'badge' => 'bg-slate-800 text-slate-300',
                'label' => 'Desconocido',
            ]
        };
    }
}
