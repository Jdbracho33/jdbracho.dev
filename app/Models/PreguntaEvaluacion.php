<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreguntaEvaluacion extends Model
{
    use HasFactory;

    protected $table = 'preguntas_evaluacion';

    protected $fillable = [
        'evaluacion_modulo_id',
        'enunciado',
        'opciones_json',
        'indice_correcto',
        'orden',
    ];

    protected $hidden = [
        'indice_correcto',
    ];

    protected function casts(): array
    {
        return [
            'evaluacion_modulo_id' => 'integer',
            'opciones_json' => 'array',
            'indice_correcto' => 'integer',
            'orden' => 'integer',
        ];
    }

    public function evaluacion(): BelongsTo
    {
        return $this->belongsTo(EvaluacionModulo::class, 'evaluacion_modulo_id');
    }
}
