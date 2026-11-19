<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleNomina extends Model
{
    use HasFactory;

    protected $table = 'detalles_nomina';

    protected $fillable = [
        'nomina_id',
        'empleado_id',
        'concepto_nomina_id',
        'tipo',
        'cantidad_horas',
        'monto',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_horas' => 'decimal:2',
            'monto' => 'decimal:2',
        ];
    }

    public function nomina(): BelongsTo
    {
        return $this->belongsTo(Nomina::class, 'nomina_id');
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }

    public function concepto(): BelongsTo
    {
        return $this->belongsTo(ConceptoNomina::class, 'concepto_nomina_id');
    }
}
