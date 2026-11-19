<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Nomina extends Model
{
    use HasFactory;

    protected $table = 'nominas';

    protected $fillable = [
        'codigo_periodo',
        'descripcion',
        'frecuencia',
        'fecha_inicio',
        'fecha_fin',
        'total_asignaciones',
        'total_deducciones',
        'total_neto',
        'estado',
        'comprobante_diario_id',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'total_asignaciones' => 'decimal:2',
            'total_deducciones' => 'decimal:2',
            'total_neto' => 'decimal:2',
        ];
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleNomina::class, 'nomina_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function comprobanteDiario(): BelongsTo
    {
        return $this->belongsTo(ComprobanteDiario::class, 'comprobante_diario_id');
    }
}
