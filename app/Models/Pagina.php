<?php

namespace App\Models;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\VisibilidadContenidoEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Pagina extends Model
{
    use HasFactory;

    public const PLANTILLAS = [
        'estandar' => 'Estándar (lectura centrada)',
        'landing' => 'Landing (secciones destacadas)',
        'documentacion' => 'Documentación (guía técnica con índice)',
        'ancho_completo' => 'Ancho completo (escaparate visual)',
    ];

    protected $table = 'paginas';

    protected $fillable = [
        'carpeta_id',
        'titulo',
        'slug',
        'ruta_completa',
        'extracto',
        'imagen_portada',
        'estado_id',
        'visibilidad_id',
        'plantilla',
        'mostrar_en_menu',
        'es_pagina_inicio',
        'orden',
        'seo_titulo',
        'seo_descripcion',
        'vistas',
        'publicado_en',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'carpeta_id' => 'integer',
            'estado_id' => EstadoPublicacionEnum::class,
            'visibilidad_id' => VisibilidadContenidoEnum::class,
            'mostrar_en_menu' => 'boolean',
            'es_pagina_inicio' => 'boolean',
            'orden' => 'integer',
            'vistas' => 'integer',
            'publicado_en' => 'datetime',
            'usuario_id' => 'integer',
        ];
    }

    public function carpeta(): BelongsTo
    {
        return $this->belongsTo(Carpeta::class, 'carpeta_id');
    }

    public function bloques(): HasMany
    {
        return $this->hasMany(BloquePagina::class, 'pagina_id')->orderBy('orden')->orderBy('id');
    }

    public function bloquesVisibles(): HasMany
    {
        return $this->hasMany(BloquePagina::class, 'pagina_id')
            ->where('visible', true)
            ->orderBy('orden')
            ->orderBy('id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function estaPublicada(): bool
    {
        return $this->estado_id === EstadoPublicacionEnum::PUBLICADO;
    }

    public function urlImagenPortada(): ?string
    {
        $ruta = preg_replace('/[\x00-\x1F\x7F]+/', '', trim((string) ($this->imagen_portada ?? ''))) ?? '';
        if ($ruta === '' || str_starts_with($ruta, '//') || str_starts_with($ruta, '/\\')) {
            return null;
        }

        $min = strtolower($ruta);
        if (str_starts_with($min, 'http://') || str_starts_with($min, 'https://') || str_starts_with($ruta, '/')) {
            return $ruta;
        }

        return Storage::disk('public')->url($ruta);
    }
}
