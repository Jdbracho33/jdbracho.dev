<?php

namespace App\Models;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\NivelCursoEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class RutaAprendizaje extends Model
{
    use HasFactory;

    protected $table = 'rutas_aprendizaje';

    protected $fillable = [
        'nombre',
        'slug',
        'descripcion',
        'nivel_id',
        'estado_id',
        'destacada',
        'orden',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'nivel_id' => NivelCursoEnum::class,
            'estado_id' => EstadoPublicacionEnum::class,
            'destacada' => 'boolean',
            'orden' => 'integer',
            'usuario_id' => 'integer',
        ];
    }

    public function cursos(): BelongsToMany
    {
        return $this->belongsToMany(Curso::class, 'curso_ruta', 'ruta_aprendizaje_id', 'curso_id')
            ->withPivot('orden')
            ->withTimestamps()
            ->orderBy('curso_ruta.orden');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
