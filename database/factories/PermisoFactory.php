<?php

namespace Database\Factories;

use App\Models\Permiso;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Permiso>
 */
class PermisoFactory extends Factory
{
    protected $model = Permiso::class;

    public function definition(): array
    {
        $modulo = fake('es_ES')->randomElement(['CMS', 'PORTAFOLIO', 'PROGRAMAS', 'ACADEMIA', 'BLOG', 'CANAL', 'SEGURIDAD']);
        $accion = str_replace('-', '_', fake('es_ES')->unique()->slug(2, false));

        return [
            'nombre' => 'Permiso '.ucfirst(str_replace('_', ' ', $accion)),
            'clave' => strtolower($modulo).'.'.$accion,
            'modulo' => $modulo,
            'descripcion' => fake('es_ES')->sentence(8),
        ];
    }
}
