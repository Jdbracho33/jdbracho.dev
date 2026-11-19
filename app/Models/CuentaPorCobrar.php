<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CuentaPorCobrar extends Model
{
    use HasFactory;

    protected $table = 'cuentas_por_cobrar';

    protected $fillable = [
        'cliente_id',
        'factura_id',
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

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function factura(): BelongsTo
    {
        return $this->belongsTo(Factura::class, 'factura_id');
    }

    public function abonos(): HasMany
    {
        return $this->hasMany(AbonoCuentaPorCobrar::class, 'cuenta_por_cobrar_id');
    }
}
