<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InscripcionCurso extends Model
{
    protected $table = 'inscripciones_curso';

    protected $fillable = [
        'usuario_id',
        'curso_id',
        'progreso_porcentaje',
        'completado_en',
    ];

    protected function casts(): array
    {
        return [
            'usuario_id' => 'integer',
            'curso_id' => 'integer',
            'progreso_porcentaje' => 'integer',
            'completado_en' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'curso_id');
    }

    public function progresos(): HasMany
    {
        return $this->hasMany(ProgresoLeccion::class, 'inscripcion_curso_id');
    }
}
