<?php

namespace App\Models;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\TipoPublicacionCanalEnum;
use App\Services\ServicioSanitizadorHtml;
use App\Traits\ConEtapasMultimedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicacionCanal extends Model
{
    use ConEtapasMultimedia;
    use HasFactory;

    protected $table = 'publicaciones_canal';

    protected $fillable = [
        'titulo',
        'slug',
        'tipo_publicacion_id',
        'resumen',
        'contenido_markdown',
        'etapas_json',
        'url_video',
        'url_recurso',
        'imagen_portada',
        'duracion_texto',
        'estado_id',
        'destacada',
        'comentarios_habilitados',
        'publicado_en',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'etapas_json' => 'array',
            'tipo_publicacion_id' => TipoPublicacionCanalEnum::class,
            'estado_id' => EstadoPublicacionEnum::class,
            'destacada' => 'boolean',
            'comentarios_habilitados' => 'boolean',
            'publicado_en' => 'datetime',
            'usuario_id' => 'integer',
        ];
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function urlVideoEmbed(): ?string
    {
        return ServicioSanitizadorHtml::urlVideoEmbed($this->url_video);
    }

    public function urlVideoDirecto(): ?string
    {
        $url = trim((string) ($this->url_video ?? ''));
        if ($url === '' || $this->urlVideoEmbed() !== null) {
            return null;
        }

        return ServicioSanitizadorHtml::esVideoDirecto($url) ? $url : null;
    }

    public function urlVideoExternoNoEmbed(): ?string
    {
        $url = trim((string) ($this->url_video ?? ''));
        if ($url === '' || $this->urlVideoEmbed() !== null || $this->urlVideoDirecto() !== null) {
            return null;
        }

        return ServicioSanitizadorHtml::esUrlHttpORelativa($url, false) ? $url : null;
    }

    public function estaPublicada(): bool
    {
        return $this->estado_id === EstadoPublicacionEnum::PUBLICADO;
    }
}
