<?php

namespace App\Models;

use App\Traits\InmutableFinanciero;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ComprobanteDiario extends Model
{
    use HasFactory, InmutableFinanciero;

    protected $table = 'comprobantes_diario';

    protected $fillable = [
        'numero_asiento',
        'fecha',
        'concepto',
        'modulo_origen',
        'documento_referencia',
        'total_debe',
        'total_haber',
        'estado',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'total_debe' => 'decimal:2',
            'total_haber' => 'decimal:2',
        ];
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(AsientoDetalle::class, 'comprobante_diario_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * Valida la regla fundamental de partida doble: Total Debe == Total Haber
     */
    public function estaBalanceado(): bool
    {
        return bccomp((string)$this->total_debe, (string)$this->total_haber, 2) === 0;
    }
}
