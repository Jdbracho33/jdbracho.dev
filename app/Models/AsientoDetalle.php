<?php

namespace App\Models;

use App\Traits\InmutableFinanciero;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AsientoDetalle extends Model
{
    use HasFactory, InmutableFinanciero;

    protected $table = 'asientos_detalles';

    protected $fillable = [
        'comprobante_diario_id',
        'cuenta_contable_id',
        'debito',
        'credito',
        'referencia_individual',
    ];

    protected function casts(): array
    {
        return [
            'debito' => 'decimal:2',
            'credito' => 'decimal:2',
        ];
    }

    public function comprobante(): BelongsTo
    {
        return $this->belongsTo(ComprobanteDiario::class, 'comprobante_diario_id');
    }

    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(CuentaContable::class, 'cuenta_contable_id');
    }
}
