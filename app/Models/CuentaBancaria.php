<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CuentaBancaria extends Model
{
    use HasFactory;

    protected $table = 'cuentas_bancarias';

    protected $fillable = [
        'banco_nombre',
        'numero_cuenta',
        'tipo_cuenta',
        'moneda_id',
        'saldo_actual',
        'cuenta_contable_codigo',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'saldo_actual' => 'decimal:2',
            'activa' => 'boolean',
        ];
    }

    public function moneda(): BelongsTo
    {
        return $this->belongsTo(Moneda::class, 'moneda_id');
    }
}
