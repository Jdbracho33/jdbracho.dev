<?php

namespace Database\Factories;

use App\Models\Rol;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Rol>
 */
class RolFactory extends Factory
{
    protected $model = Rol::class;

    public function definition(): array
    {
        $nombre = 'Rol '.fake('es_ES')->unique()->words(2, true);

        return [
            'nombre' => $nombre,
            'clave' => Str::slug($nombre, '_'),
            'descripcion' => fake('es_ES')->sentence(8),
            'es_sistema' => false,
        ];
    }
}
