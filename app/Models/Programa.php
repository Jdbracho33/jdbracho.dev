<?php

namespace App\Models;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\TipoAccesoEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Traits\ConEtapasMultimedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Programa extends Model
{
    use ConEtapasMultimedia;
    use HasFactory;

    protected $table = 'programas';

    protected $fillable = [
        'nombre',
        'slug',
        'resumen',
        'descripcion_markdown',
        'imagen_portada',
        'categoria',
        'plataformas_json',
        'etapas_json',
        'requisitos_sistema',
        'tipo_acceso_id',
        'visibilidad_id',
        'estado_id',
        'precio_usd',
        'es_producto_estrella',
        'destacado',
        'comentarios_habilitados',
        'descargas_totales',
        'orden',
        'publicado_en',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'plataformas_json' => 'array',
            'etapas_json' => 'array',
            'tipo_acceso_id' => TipoAccesoEnum::class,
            'visibilidad_id' => VisibilidadContenidoEnum::class,
            'estado_id' => EstadoPublicacionEnum::class,
            'precio_usd' => 'decimal:2',
            'es_producto_estrella' => 'boolean',
            'destacado' => 'boolean',
            'comentarios_habilitados' => 'boolean',
            'descargas_totales' => 'integer',
            'orden' => 'integer',
            'publicado_en' => 'datetime',
            'usuario_id' => 'integer',
        ];
    }

    public function versiones(): HasMany
    {
        return $this->hasMany(VersionPrograma::class, 'programa_id')
            ->orderByDesc('es_actual')
            ->orderByDesc('publicado_en')
            ->orderByDesc('id');
    }

    public function versionActual(): HasOne
    {
        return $this->hasOne(VersionPrograma::class, 'programa_id')
            ->ofMany(['id' => 'max'], function ($query): void {
                $query->where('es_actual', true);
            });
    }

    public function descargas(): HasMany
    {
        return $this->hasMany(DescargaPrograma::class, 'programa_id');
    }

    public function solicitudesLicencia(): HasMany
    {
        return $this->hasMany(SolicitudLicencia::class, 'programa_id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function estaPublicado(): bool
    {
        return $this->estado_id === EstadoPublicacionEnum::PUBLICADO;
    }
}
