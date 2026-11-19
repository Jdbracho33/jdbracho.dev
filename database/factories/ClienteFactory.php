<?php

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory al estilo Coderfree para Clientes.
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Cliente>
 */
class ClienteFactory extends Factory
{
    protected $model = Cliente::class;

    public function definition(): array
    {
        $faker = fake('es_ES');
        $tipoDoc = $faker->randomElement(['V', 'J', 'G', 'E']);
        $numDoc = $tipoDoc . '-' . $faker->unique()->numberBetween(10000000, 32000000) . ($tipoDoc === 'J' ? '-0' : '');

        return [
            'tipo_documento' => $tipoDoc,
            'numero_documento' => $numDoc,
            'nombre_razon_social' => $tipoDoc === 'J' ? $faker->company() . ' ' . $faker->companySuffix() : $faker->name(),
            'direccion' => $faker->address(),
            'telefono' => $faker->phoneNumber(),
            'email' => $faker->unique()->safeEmail(),
            'dias_credito' => $faker->randomElement([0, 0, 7, 15, 30]),
            'limite_credito' => $faker->randomElement([0, 500, 1000, 2500, 5000]),
            'saldo_pendiente' => 0,
            'cuenta_contable_codigo' => '1.1.02.01.001',
            'activo' => true,
        ];
    }
}
