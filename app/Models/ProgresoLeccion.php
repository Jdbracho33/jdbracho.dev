<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgresoLeccion extends Model
{
    protected $table = 'progreso_lecciones';

    protected $fillable = [
        'inscripcion_curso_id',
        'leccion_id',
        'usuario_id',
        'completada',
        'completada_en',
    ];

    protected function casts(): array
    {
        return [
            'inscripcion_curso_id' => 'integer',
            'leccion_id' => 'integer',
            'usuario_id' => 'integer',
            'completada' => 'boolean',
            'completada_en' => 'datetime',
        ];
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(InscripcionCurso::class, 'inscripcion_curso_id');
    }

    public function leccion(): BelongsTo
    {
        return $this->belongsTo(Leccion::class, 'leccion_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
