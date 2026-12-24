<?php

namespace App\Models;

use App\Enums\EstadoPublicacionEnum;
use App\Traits\ConEtapasMultimedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProyectoPortafolio extends Model
{
    use ConEtapasMultimedia;
    use HasFactory;

    protected $table = 'proyectos_portafolio';

    protected $fillable = [
        'titulo',
        'slug',
        'cliente',
        'categoria',
        'resumen',
        'descripcion_markdown',
        'imagen_portada',
        'galeria_json',
        'etapas_json',
        'tecnologias_json',
        'url_demo',
        'url_repositorio',
        'estado_id',
        'destacado',
        'comentarios_habilitados',
        'orden',
        'publicado_en',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'galeria_json' => 'array',
            'etapas_json' => 'array',
            'tecnologias_json' => 'array',
            'estado_id' => EstadoPublicacionEnum::class,
            'destacado' => 'boolean',
            'comentarios_habilitados' => 'boolean',
            'orden' => 'integer',
            'publicado_en' => 'datetime',
            'usuario_id' => 'integer',
        ];
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function estaPublicado(): bool
    {
        return $this->estado_id === EstadoPublicacionEnum::PUBLICADO;
    }

    public function urlImagenPortada(): ?string
    {
        $ruta = preg_replace('/[\x00-\x1F\x7F]+/', '', trim((string) ($this->imagen_portada ?? ''))) ?? '';
        if ($ruta === '' || str_starts_with($ruta, '//') || str_starts_with($ruta, '/\\') || str_starts_with($ruta, '#')) {
            return null;
        }

        $min = strtolower($ruta);
        if (str_starts_with($min, 'http://') || str_starts_with($min, 'https://') || str_starts_with($ruta, '/')) {
            return $ruta;
        }

        return Storage::disk('public')->url($ruta);
    }
}
