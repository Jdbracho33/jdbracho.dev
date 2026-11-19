<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelo de Períodos Fiscales Mensuales.
 * Controla el bloqueo duro contra modificaciones o inserciones de transacciones en períodos cerrados.
 */
class PeriodoFiscal extends Model
{
    use HasFactory, Auditable;

    protected $table = 'periodos_fiscales';

    public const ESTADO_ABIERTO = 'ABIERTO';
    public const ESTADO_CERRADO = 'CERRADO';

    protected $fillable = [
        'anio',
        'mes',
        'estado',
        'cerrado_por_id',
        'fecha_cierre',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'mes' => 'integer',
            'fecha_cierre' => 'datetime',
        ];
    }

    public function cerradoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'cerrado_por_id');
    }

    public function esCerrado(): bool
    {
        return strtoupper((string) $this->estado) === self::ESTADO_CERRADO;
    }

    public function esAbierto(): bool
    {
        return strtoupper((string) $this->estado) === self::ESTADO_ABIERTO;
    }
}
