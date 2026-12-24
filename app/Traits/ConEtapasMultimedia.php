<?php

namespace App\Traits;

use App\Models\Comentario;
use App\Models\ConfiguracionSitio;
use App\Models\IntentoQuizTemario;
use App\Services\ServicioBloquesMultimedia;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait ConEtapasMultimedia
{
    /**
     * Devuelve las etapas multimedia (escrito, foto, video, enlace, vinculado y quiz) listas para renderizar.
     *
     * @return list<array<string, mixed>>
     */
    public function etapasNormalizadas(): array
    {
        $raw = $this->getAttributes()['etapas_json'] ?? null;
        if ($raw === null) {
            return [];
        }

        return app(ServicioBloquesMultimedia::class)->normalizarEtapas(
            is_array($this->etapas_json) ? $this->etapas_json : null
        );
    }

    public function tieneEtapasMultimedia(): bool
    {
        return $this->etapasNormalizadas() !== [];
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

    public function intentosQuizTemario(): MorphMany
    {
        return $this->morphMany(IntentoQuizTemario::class, 'evaluable')->latest('id');
    }

    public function comentarios(): MorphMany
    {
        return $this->morphMany(Comentario::class, 'comentable')->latest('id');
    }

    public function comentariosActivos(): bool
    {
        if (! ConfiguracionSitio::obtener()->comentariosHabilitadosGlobal()) {
            return false;
        }

        $attrs = $this->getAttributes();
        if (! array_key_exists('comentarios_habilitados', $attrs)) {
            return true;
        }

        return (bool) $attrs['comentarios_habilitados'];
    }
}
