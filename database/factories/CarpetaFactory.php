<?php

namespace Database\Factories;

use App\Enums\VisibilidadContenidoEnum;
use App\Models\Carpeta;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Carpeta>
 */
class CarpetaFactory extends Factory
{
    protected $model = Carpeta::class;

    public function definition(): array
    {
        $nombre = ucfirst(fake('es_ES')->unique()->words(2, true));
        $slug = Str::slug($nombre);

        return [
            'carpeta_padre_id' => null,
            'nombre' => $nombre,
            'slug' => $slug,
            'ruta_completa' => $slug,
            'descripcion' => fake('es_ES')->sentence(10),
            'icono' => 'folder',
            'color' => fake('es_ES')->randomElement(['indigo', 'emerald', 'sky', 'amber', 'violet']),
            'orden' => 0,
            'visibilidad_id' => VisibilidadContenidoEnum::PUBLICA,
            'mostrar_en_menu' => false,
            'mostrar_en_portada' => false,
            'activa' => true,
            'usuario_id' => null,
        ];
    }
}
