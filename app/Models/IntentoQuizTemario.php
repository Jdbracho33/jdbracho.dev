<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class IntentoQuizTemario extends Model
{
    protected $table = 'intentos_quiz_temario';

    protected $fillable = [
        'evaluable_type',
        'evaluable_id',
        'etapa_id',
        'usuario_id',
        'sesion_clave',
        'respuestas_json',
        'correctas',
        'total_preguntas',
        'puntaje_porcentaje',
        'completado_en',
    ];

    protected function casts(): array
    {
        return [
            'evaluable_id' => 'integer',
            'usuario_id' => 'integer',
            'respuestas_json' => 'array',
            'correctas' => 'integer',
            'total_preguntas' => 'integer',
            'puntaje_porcentaje' => 'integer',
            'completado_en' => 'datetime',
        ];
    }

    public function evaluable(): MorphTo
    {
        return $this->morphTo();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
