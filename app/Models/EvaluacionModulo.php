<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvaluacionModulo extends Model
{
    use HasFactory;

    protected $table = 'evaluaciones_modulo';

    protected $fillable = [
        'modulo_curso_id',
        'titulo',
        'descripcion',
        'puntaje_minimo',
        'obligatoria',
        'activa',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'modulo_curso_id' => 'integer',
            'puntaje_minimo' => 'integer',
            'obligatoria' => 'boolean',
            'activa' => 'boolean',
            'orden' => 'integer',
        ];
    }

    public function modulo(): BelongsTo
    {
        return $this->belongsTo(ModuloCurso::class, 'modulo_curso_id');
    }

    public function preguntas(): HasMany
    {
        return $this->hasMany(PreguntaEvaluacion::class, 'evaluacion_modulo_id')
            ->orderBy('orden')
            ->orderBy('id');
    }

    public function intentos(): HasMany
    {
        return $this->hasMany(IntentoEvaluacion::class, 'evaluacion_modulo_id')->latest('id');
    }
}
