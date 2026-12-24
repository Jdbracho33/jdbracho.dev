<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntentoEvaluacion extends Model
{
    protected $table = 'intentos_evaluacion';

    protected $fillable = [
        'evaluacion_modulo_id',
        'usuario_id',
        'respuestas_json',
        'puntaje_porcentaje',
        'aprobado',
        'completado_en',
    ];

    protected function casts(): array
    {
        return [
            'evaluacion_modulo_id' => 'integer',
            'usuario_id' => 'integer',
            'respuestas_json' => 'array',
            'puntaje_porcentaje' => 'integer',
            'aprobado' => 'boolean',
            'completado_en' => 'datetime',
        ];
    }

    public function evaluacion(): BelongsTo
    {
        return $this->belongsTo(EvaluacionModulo::class, 'evaluacion_modulo_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
