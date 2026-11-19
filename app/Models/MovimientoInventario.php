<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\InmutableFinanciero;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MovimientoInventario extends Model
{
    use HasFactory, Auditable, InmutableFinanciero;

    protected $table = 'movimientos_inventario';

    protected $fillable = [
        'correlativo',
        'tipo_movimiento_id',
        'tipo_movimiento',
        'deposito_id',
        'producto_id',
        'deposito_origen_id',
        'deposito_destino_id',
        'documento_tipo',
        'documento_id',
        'motivo',
        'fecha',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
            'tipo_movimiento_id' => 'integer',
            'deposito_id' => 'integer',
            'producto_id' => 'integer',
        ];
    }

    public function setTipoMovimientoAttribute(mixed $value): void
    {
        $enum = \App\Enums\TipoMovimientoInventarioEnum::desdeTexto($value);
        $this->attributes['tipo_movimiento'] = $enum->name;
        $this->attributes['tipo_movimiento_id'] = $enum->value;
    }

    public function getTipoMovimientoEnumAttribute(): \App\Enums\TipoMovimientoInventarioEnum
    {
        return \App\Enums\TipoMovimientoInventarioEnum::desdeTexto($this->tipo_movimiento_id ?? $this->attributes['tipo_movimiento'] ?? 1);
    }

    public function origen(): BelongsTo
    {
        return $this->belongsTo(Deposito::class, 'deposito_origen_id');
    }

    public function destino(): BelongsTo
    {
        return $this->belongsTo(Deposito::class, 'deposito_destino_id');
    }

    public function deposito(): BelongsTo
    {
        return $this->belongsTo(Deposito::class, 'deposito_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleMovimientoInventario::class, 'movimiento_inventario_id');
    }
}
