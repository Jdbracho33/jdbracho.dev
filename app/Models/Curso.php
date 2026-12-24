<?php

namespace App\Models;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\NivelCursoEnum;
use App\Enums\TipoAccesoEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Curso extends Model
{
    use HasFactory;

    protected $table = 'cursos';

    protected $fillable = [
        'categoria_id',
        'titulo',
        'slug',
        'subtitulo',
        'descripcion_markdown',
        'imagen_portada',
        'nivel_id',
        'tipo_acceso_id',
        'estado_id',
        'precio_usd',
        'duracion_estimada_min',
        'destacado',
        'comentarios_habilitados',
        'publicado_en',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'categoria_id' => 'integer',
            'nivel_id' => NivelCursoEnum::class,
            'tipo_acceso_id' => TipoAccesoEnum::class,
            'estado_id' => EstadoPublicacionEnum::class,
            'precio_usd' => 'decimal:2',
            'duracion_estimada_min' => 'integer',
            'destacado' => 'boolean',
            'comentarios_habilitados' => 'boolean',
            'publicado_en' => 'datetime',
            'usuario_id' => 'integer',
        ];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaContenido::class, 'categoria_id');
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function modulos(): HasMany
    {
        return $this->hasMany(ModuloCurso::class, 'curso_id')->orderBy('orden')->orderBy('id');
    }

    public function lecciones(): HasManyThrough
    {
        return $this->hasManyThrough(Leccion::class, ModuloCurso::class, 'curso_id', 'modulo_curso_id');
    }

    public function rutas(): BelongsToMany
    {
        return $this->belongsToMany(RutaAprendizaje::class, 'curso_ruta', 'curso_id', 'ruta_aprendizaje_id')
            ->withPivot('orden')
            ->withTimestamps();
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(InscripcionCurso::class, 'curso_id');
    }

    public function certificados(): HasMany
    {
        return $this->hasMany(Certificado::class, 'curso_id');
    }

    public function estaPublicado(): bool
    {
        return $this->estado_id === EstadoPublicacionEnum::PUBLICADO;
    }
}
