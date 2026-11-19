<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CuentaPorPagar extends Model
{
    use HasFactory;

    protected $table = 'cuentas_por_pagar';

    protected $fillable = [
        'proveedor_id',
        'compra_id',
        'monto_total',
        'monto_abonado',
        'monto_restante',
        'fecha_emision',
        'fecha_vencimiento',
        'estado_id',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'monto_total' => 'decimal:2',
            'monto_abonado' => 'decimal:2',
            'monto_restante' => 'decimal:2',
            'fecha_emision' => 'date',
            'fecha_vencimiento' => 'date',
            'estado_id' => 'integer',
        ];
    }

    public function setEstadoAttribute(mixed $value): void
    {
        $enum = \App\Enums\EstadoCuentaEnum::desdeTexto($value);
        $this->attributes['estado'] = $enum->name;
        $this->attributes['estado_id'] = $enum->value;
    }

    public function getEstadoEnumAttribute(): \App\Enums\EstadoCuentaEnum
    {
        return \App\Enums\EstadoCuentaEnum::desdeTexto($this->estado_id ?? $this->attributes['estado'] ?? 1);
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'compra_id');
    }

    public function abonos(): HasMany
    {
        return $this->hasMany(AbonoCuentaPorPagar::class, 'cuenta_por_pagar_id');
    }

    public function estaVencida(): bool
    {
        return $this->estado !== 'PAGADA' && $this->fecha_vencimiento < now()->startOfDay();
    }

    public function diasRestantes(): int
    {
        return (int) now()->diffInDays($this->fecha_vencimiento, false);
    }
}
