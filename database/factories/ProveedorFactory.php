<?php

namespace Database\Factories;

use App\Models\Proveedor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory al estilo Coderfree para Proveedores.
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<App\Models\Proveedor>
 */
class ProveedorFactory extends Factory
{
    protected $model = Proveedor::class;

    public function definition(): array
    {
        $faker = fake('es_ES');
        $numDoc = 'J-' . $faker->unique()->numberBetween(10000000, 50000000) . '-9';

        return [
            'tipo_documento' => 'J',
            'numero_documento' => $numDoc,
            'nombre_razon_social' => 'Distribuidora ' . $faker->company() . ' C.A.',
            'contacto_nombre' => $faker->name(),
            'direccion' => $faker->address(),
            'telefono' => $faker->phoneNumber(),
            'email' => $faker->unique()->companyEmail(),
            'dias_credito' => $faker->randomElement([15, 30, 45, 60]),
            'saldo_pendiente' => 0,
            'cuenta_contable_codigo' => '2.1.01.01.001',
            'activo' => true,
        ];
    }
}
