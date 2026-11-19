<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\UnidadMedida;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory al estilo Coderfree (Víctor Arana) para generar productos realistas.
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Producto>
 */
class ProductoFactory extends Factory
{
    protected $model = Producto::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $faker = fake('es_ES');

        $articulos = [
            'Arroz Blanco Tipo I 1Kg',
            'Harina de Maíz Precocida 1Kg',
            'Aceite Vegetal Comestible 1L',
            'Pasta Larga Espagueti 1Kg',
            'Azúcar Refinada Especial 1Kg',
            'Café Tostado y Molido 500g',
            'Leche Completa Pasteurizada 1L',
            'Atún enlatado al natural 140g',
            'Mayonesa Tradicional 445g',
            'Salsa de Tomate Ketchup 397g',
            'Mantequilla con Sal 250g',
            'Detergente en Polvo Multiuso 1Kg',
            'Jabón de Tocador Cremoso 130g',
            'Crema Dental Protección Total 100ml',
            'Papel Higiénico Doble Hoja 4 Rollos',
            'Refresco Cola 2 Litros',
            'Agua Mineral Sin Gas 1.5L',
            'Galletas Dulces Rellenas 108g',
            'Queso Blanco Duro Llanero 1Kg',
            'Pechuga de Pollo Fresca 1Kg'
        ];

        $nombre = $faker->randomElement($articulos) . ' ' . $faker->unique()->randomNumber(3);
        $costo = $faker->randomFloat(4, 0.80, 25.00);
        $margenGanancia = 1.30; // 30% de margen
        $precioVenta = round($costo * $margenGanancia, 2);

        return [
            'codigo_barras' => $faker->unique()->ean13(),
            'codigo_interno' => 'ART-' . $faker->unique()->numberBetween(1000, 99999),
            'nombre' => $nombre,
            'descripcion' => $faker->sentence(10),
            'categoria_id' => Categoria::inRandomOrder()->first()?->id ?? 1,
            'unidad_medida_id' => UnidadMedida::inRandomOrder()->first()?->id ?? 1,
            'tipo_costeo' => 'PROMEDIO',
            'costo_promedio' => $costo,
            'ultimo_costo' => $costo,
            'precio_venta_base' => $precioVenta,
            'alicuota_iva' => $faker->randomElement([16.00, 16.00, 16.00, 8.00, 0.00]),
            'stock_minimo' => $faker->numberBetween(5, 15),
            'stock_maximo' => $faker->numberBetween(100, 500),
            'es_pesable' => false,
            'unidades_por_caja' => $faker->randomElement([12.0, 20.0, 24.0, 1.0]),
            // Imagen de prueba vía Picsum / Unsplash
            'imagen_url' => 'https://picsum.photos/seed/' . $faker->unique()->slug() . '/640/480',
            'cuenta_inventario_codigo' => '1.1.03.01.001',
            'cuenta_costo_codigo' => '5.1.01.01.001',
            'cuenta_venta_codigo' => '4.1.01.01.001',
            'activo' => true,
        ];
    }
}
