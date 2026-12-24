<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ModuloCurso extends Model
{
    use HasFactory;

    protected $table = 'modulos_curso';

    protected $fillable = [
        'curso_id',
        'titulo',
        'descripcion',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'curso_id' => 'integer',
            'orden' => 'integer',
        ];
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'curso_id');
    }

    public function lecciones(): HasMany
    {
        return $this->hasMany(Leccion::class, 'modulo_curso_id')->orderBy('orden')->orderBy('id');
    }

    public function evaluaciones(): HasMany
    {
        return $this->hasMany(EvaluacionModulo::class, 'modulo_curso_id')->orderBy('orden')->orderBy('id');
    }
}
