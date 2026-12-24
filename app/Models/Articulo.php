<?php

namespace App\Models;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Traits\ConEtapasMultimedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Articulo extends Model
{
    use ConEtapasMultimedia;
    use HasFactory;

    protected $table = 'articulos';

    protected $fillable = [
        'categoria_id',
        'titulo',
        'slug',
        'extracto',
        'contenido_markdown',
        'etapas_json',
        'imagen_portada',
        'estado_id',
        'visibilidad_id',
        'tiempo_lectura_min',
        'vistas',
        'destacado',
        'comentarios_habilitados',
        'seo_titulo',
        'seo_descripcion',
        'publicado_en',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'categoria_id' => 'integer',
            'etapas_json' => 'array',
            'estado_id' => EstadoPublicacionEnum::class,
            'visibilidad_id' => VisibilidadContenidoEnum::class,
            'tiempo_lectura_min' => 'integer',
            'vistas' => 'integer',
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

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function etiquetas(): BelongsToMany
    {
        return $this->belongsToMany(Etiqueta::class, 'articulo_etiqueta', 'articulo_id', 'etiqueta_id')->withTimestamps();
    }

    public function estaPublicado(): bool
    {
        return $this->estado_id === EstadoPublicacionEnum::PUBLICADO;
    }
}
