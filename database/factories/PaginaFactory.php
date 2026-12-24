<?php

namespace Database\Factories;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\VisibilidadContenidoEnum;
use App\Models\Pagina;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pagina>
 */
class PaginaFactory extends Factory
{
    protected $model = Pagina::class;

    public function definition(): array
    {
        $titulo = ucfirst(fake('es_ES')->unique()->words(4, true));
        $slug = Str::slug($titulo);

        return [
            'carpeta_id' => null,
            'titulo' => $titulo,
            'slug' => $slug,
            'ruta_completa' => $slug,
            'extracto' => fake('es_ES')->sentence(16),
            'imagen_portada' => null,
            'estado_id' => EstadoPublicacionEnum::PUBLICADO,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA,
            'plantilla' => 'estandar',
            'mostrar_en_menu' => false,
            'es_pagina_inicio' => false,
            'orden' => 0,
            'seo_titulo' => $titulo,
            'seo_descripcion' => fake('es_ES')->sentence(15),
            'vistas' => 0,
            'publicado_en' => now(),
            'usuario_id' => null,
        ];
    }
}
