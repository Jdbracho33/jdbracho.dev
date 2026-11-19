<?php

namespace Database\Factories;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Factory al estilo Coderfree (Víctor Arana) para Usuarios del Sistema.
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
            'password' => static::$password ??= Hash::make('password123'),
            'activo' => true,
            'email_verificado_en' => now(),
            'token_recordar' => Str::random(10),
        ];
    }

    /**
     * Estado para usuario inactivo / suspendido.
     */
    public function inactivo(): static
    {
        return $this->state(fn (array $attributes) => [
            'activo' => false,
        ]);
    }
}
