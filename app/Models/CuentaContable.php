<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CuentaContable extends Model
{
    use HasFactory;

    protected $table = 'cuentas_contables';

    protected $fillable = [
        'codigo',
        'nombre',
        'tipo',
        'naturaleza',
        'nivel',
        'cuenta_padre_id',
        'permite_movimiento',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'permite_movimiento' => 'boolean',
            'activo' => 'boolean',
            'nivel' => 'integer',
        ];
    }

    public function padre(): BelongsTo
    {
        return $this->belongsTo(CuentaContable::class, 'cuenta_padre_id');
    }

    public function subcuentas(): HasMany
    {
        return $this->hasMany(CuentaContable::class, 'cuenta_padre_id');
    }

    public function asientosDetalles(): HasMany
    {
        return $this->hasMany(AsientoDetalle::class, 'cuenta_contable_id');
    }
}
