<?php

namespace Database\Factories;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Usuario>
 */
class UsuarioFactory extends Factory
{
    protected $model = Usuario::class;

    protected static ?string $password;

    public function definition(): array
    {
        $faker = fake('es_ES');

        return [
            'nombre' => $faker->name(),
            'email' => $faker->unique()->safeEmail(),
            'telefono' => '+58 412 '.$faker->numerify('### ####'),
            'titulo_profesional' => $faker->randomElement([
                'Desarrollador Full-Stack',
                'Estudiante de Ingeniería',
                'Arquitecto de Software',
                'Especialista Laravel',
                'Cliente Empresarial',
            ]),
            'biografia' => $faker->sentence(14),
            'password' => static::$password ??= Hash::make('Password123!'),
            'activo' => true,
            'email_verificado_en' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn (array $attributes) => [
            'activo' => false,
        ]);
    }
}
