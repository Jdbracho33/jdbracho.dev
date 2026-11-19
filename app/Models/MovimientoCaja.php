<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoCaja extends Model
{
    use HasFactory;

    protected $table = 'movimientos_caja';

    protected $fillable = [
        'caja_id',
        'usuario_id',
        'supervisor_id',
        'tipo',
        'moneda_codigo',
        'monto',
        'monto_equivalente_ref',
        'motivo',
        'comprobante_numero',
        'fecha_hora',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'monto_equivalente_ref' => 'decimal:2',
            'fecha_hora' => 'datetime',
        ];
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class, 'caja_id');
    }

    public function cajero(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'supervisor_id');
    }
}
