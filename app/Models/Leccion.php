<?php

namespace App\Models;

use App\Enums\TipoContenidoLeccionEnum;
use App\Services\ServicioBloquesMultimedia;
use App\Services\ServicioSanitizadorHtml;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Leccion extends Model
{
    use HasFactory;

    protected $table = 'lecciones';

    protected $fillable = [
        'modulo_curso_id',
        'titulo',
        'slug',
        'resumen',
        'tipo_contenido_id',
        'contenido_markdown',
        'url_video',
        'ruta_imagen',
        'ruta_video',
        'recursos_json',
        'etapas_json',
        'duracion_minutos',
        'es_gratuita',
        'orden',
        'publicada',
        'comentarios_habilitados',
    ];

    protected function casts(): array
    {
        return [
            'modulo_curso_id' => 'integer',
            'tipo_contenido_id' => TipoContenidoLeccionEnum::class,
            'recursos_json' => 'array',
            'etapas_json' => 'array',
            'duracion_minutos' => 'integer',
            'es_gratuita' => 'boolean',
            'orden' => 'integer',
            'publicada' => 'boolean',
            'comentarios_habilitados' => 'boolean',
        ];
    }

    public function modulo(): BelongsTo
    {
        return $this->belongsTo(ModuloCurso::class, 'modulo_curso_id');
    }

    public function comentarios(): MorphMany
    {
        return $this->morphMany(Comentario::class, 'comentable')->latest('id');
    }

    public function intentosQuizTemario(): MorphMany
    {
        return $this->morphMany(IntentoQuizTemario::class, 'evaluable')->latest('id');
    }

    public function progresos(): HasMany
    {
        return $this->hasMany(ProgresoLeccion::class, 'leccion_id');
    }

    public function tipoContenido(): TipoContenidoLeccionEnum
    {
        if ($this->tipo_contenido_id instanceof TipoContenidoLeccionEnum) {
            return $this->tipo_contenido_id;
        }

        return TipoContenidoLeccionEnum::tryFrom((int) ($this->tipo_contenido_id ?? 1))
            ?? TipoContenidoLeccionEnum::ESCRITO;
    }

    public function urlVideoEmbed(): ?string
    {
        return ServicioSanitizadorHtml::urlVideoEmbed($this->url_video)
            ?? ServicioSanitizadorHtml::urlVideoEmbed($this->urlEnlaceExterno());
    }

    public function urlVideoDirecto(): ?string
    {
        if ($this->url_video && ServicioSanitizadorHtml::esVideoDirecto($this->url_video)) {
            return $this->url_video;
        }

        return null;
    }

    public function urlVideoExternoNoEmbed(): ?string
    {
        $url = trim((string) ($this->url_video ?? ''));
        if ($url === '' || $this->urlVideoEmbed() !== null || $this->urlVideoDirecto() !== null) {
            return null;
        }

        return ServicioSanitizadorHtml::esUrlHttpORelativa($url, false) ? $url : null;
    }

    public function urlEnlaceExterno(): ?string
    {
        $url = is_array($this->recursos_json) ? trim((string) ($this->recursos_json['enlace_url'] ?? '')) : '';
        if ($url === '') {
            return null;
        }

        return ServicioSanitizadorHtml::esUrlHttpORelativa($url, false) ? $url : null;
    }

    public function tituloEnlaceExterno(): string
    {
        $titulo = is_array($this->recursos_json) ? trim((string) ($this->recursos_json['enlace_titulo'] ?? '')) : '';
        if ($titulo !== '') {
            return $titulo;
        }

        $url = $this->urlEnlaceExterno();

        return $url ? (string) (parse_url($url, PHP_URL_HOST) ?: 'Abrir recurso externo') : 'Abrir enlace';
    }

    public function urlImagenPublica(): ?string
    {
        return self::resolverUrlPublica($this->ruta_imagen);
    }

    public function urlVideoArchivo(): ?string
    {
        return self::resolverUrlPublica($this->ruta_video);
    }

    /**
     * Devuelve las etapas normalizadas y listas para renderizar en el Aula Virtual.
     *
     * @return list<array<string, mixed>>
     */
    public function etapasNormalizadas(): array
    {
        return app(ServicioBloquesMultimedia::class)->normalizarEtapas(
            is_array($this->etapas_json) ? $this->etapas_json : null
        );
    }

    public function tieneQuizzesMultimedia(): bool
    {
        foreach ($this->etapasNormalizadas() as $etapa) {
            if (($etapa['tipo'] ?? '') === 'quiz' && ! empty($etapa['quiz_preguntas'])) {
                return true;
            }
        }

        return false;
    }

    public static function resolverUrlPublica(?string $valor): ?string
    {
        $limpio = trim((string) ($valor ?? ''));
        if ($limpio === '') {
            return null;
        }

        if (preg_match('/^https?:\/\//i', $limpio)) {
            return ServicioSanitizadorHtml::esUrlHttpORelativa($limpio, false) ? $limpio : null;
        }

        if (str_starts_with($limpio, '/')) {
            return ServicioSanitizadorHtml::esUrlHttpORelativa($limpio, true) ? $limpio : null;
        }

        return asset('storage/'.ltrim($limpio, '/'));
    }
}
