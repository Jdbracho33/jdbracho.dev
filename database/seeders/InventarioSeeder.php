<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\CuentaBancaria;
use App\Models\Deposito;
use App\Models\InventarioDeposito;
use App\Models\Moneda;
use App\Models\Producto;
use App\Models\ProductoCombo;
use App\Models\ProductoLote;
use App\Models\UnidadMedida;
use Illuminate\Database\Seeder;

/**
 * Seeder del Módulo de Inventario, Almacenes, Lotes FEFO y Tesorería.
 */
class InventarioSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Unidades de Medida
        $unidad = UnidadMedida::firstOrCreate(
            ['abreviatura' => 'UND'],
            [
                'nombre' => 'Unidad',
                'factor_conversion_base' => 1.0000,
                'es_unidad_base' => true,
            ]
        );

        $caja = UnidadMedida::firstOrCreate(
            ['abreviatura' => 'CJ12'],
            [
                'nombre' => 'Caja x 12 Unidades',
                'factor_conversion_base' => 12.0000,
                'es_unidad_base' => false,
            ]
        );

        $bulto = UnidadMedida::firstOrCreate(
            ['abreviatura' => 'BL24'],
            [
                'nombre' => 'Bulto x 24 Unidades',
                'factor_conversion_base' => 24.0000,
                'es_unidad_base' => false,
            ]
        );

        $kilo = UnidadMedida::firstOrCreate(
            ['abreviatura' => 'KG'],
            [
                'nombre' => 'Kilogramo',
                'factor_conversion_base' => 1.0000,
                'es_unidad_base' => true,
                'es_pesable' => true,
            ]
        );

        // 2. Categorías Comerciales
        $categorias = [
            ['codigo' => 'CAT-ALIM', 'nombre' => 'Alimentos y Víveres Secos', 'descripcion' => 'Arroz, pastas, harinas, granos y aceites'],
            ['codigo' => 'CAT-LACT', 'nombre' => 'Lácteos, Embutidos y Refrigerados', 'descripcion' => 'Quesos, jamones, mantequillas y leches'],
            ['codigo' => 'CAT-BEBI', 'nombre' => 'Bebidas, Jugos y Refrescos', 'descripcion' => 'Agua mineral, refrescos, maltas y jugos pasteurizados'],
            ['codigo' => 'CAT-LIMP', 'nombre' => 'Limpieza y Aseo del Hogar', 'descripcion' => 'Detergentes, cloro, desinfectantes y jabones'],
            ['codigo' => 'CAT-CUID', 'nombre' => 'Cuidado Personal y Belleza', 'descripcion' => 'Champú, cremas dentales, desodorantes y jabones de baño'],
            ['codigo' => 'CAT-COMB', 'nombre' => 'Combos y Promociones Especiales', 'descripcion' => 'Kits de productos compuestos con materias primas'],
        ];

        foreach ($categorias as $cat) {
            Categoria::firstOrCreate(
                ['codigo' => $cat['codigo']],
                $cat
            );
        }

        // 3. Depósitos / Sucursales Comerciales
        $depositoPrincipal = Deposito::firstOrCreate(
            ['codigo' => 'DEP-01'],
            [
                'nombre' => 'Tienda Principal Caracas',
                'ubicacion' => 'Piso Central / Galpón A-101',
                'direccion' => 'Av. Francisco de Miranda, Edif. Centro Seguros, Chacao',
                'ciudad' => 'Caracas',
                'telefono' => '+58 212-9511111',
                'es_principal' => true,
                'es_sucursal' => true,
                'activo' => true,
            ]
        );

        $depositoSecundario = Deposito::firstOrCreate(
            ['codigo' => 'DEP-02'],
            [
                'nombre' => 'Sucursal Tienda Valencia',
                'ubicacion' => 'Piso de Venta / Góndolas',
                'direccion' => 'Av. Bolívar Norte, C.C. Sambil Valencia, Nivel Autopista, Local L-102',
                'ciudad' => 'Valencia',
                'telefono' => '+58 241-8255555',
                'es_principal' => false,
                'es_sucursal' => true,
                'activo' => true,
            ]
        );

        $depositoMaracay = Deposito::firstOrCreate(
            ['codigo' => 'DEP-03'],
            [
                'nombre' => 'Sucursal Tienda Maracay',
                'ubicacion' => 'Piso de Venta / Pasillo 3',
                'direccion' => 'Av. Las Delicias, C.C. Las Américas, Nivel Planta, Local P-14',
                'ciudad' => 'Maracay',
                'telefono' => '+58 243-2321122',
                'es_principal' => false,
                'es_sucursal' => true,
                'activo' => true,
            ]
        );

        $depositoTransito = Deposito::firstOrCreate(
            ['codigo' => 'DEP-TRANS'],
            [
                'nombre' => 'Almacén Virtual de Mercancía En Tránsito',
                'ubicacion' => 'Flota de Transporte / Logística',
                'direccion' => 'Ruta Logística Nacional',
                'ciudad' => 'Nacional',
                'telefono' => '+58 414-1234567',
                'es_principal' => false,
                'es_sucursal' => false,
                'activo' => true,
            ]
        );

        // 4. Generación de Productos de Prueba con Factory
        if (Producto::count() === 0) {
            $productos = Producto::factory()->count(30)->create();
        } else {
            $productos = Producto::all();
        }

        // 5. Asignación de Stock Inicial y Lotes FEFO en los Depósitos
        foreach ($productos as $producto) {
            InventarioDeposito::updateOrCreate(
                [
                    'producto_id' => $producto->id,
                    'deposito_id' => $depositoPrincipal->id,
                ],
                [
                    'cantidad_disponible' => rand(50, 200),
                    'cantidad_reservada' => 0,
                ]
            );

            InventarioDeposito::updateOrCreate(
                [
                    'producto_id' => $producto->id,
                    'deposito_id' => $depositoSecundario->id,
                ],
                [
                    'cantidad_disponible' => rand(15, 60),
                    'cantidad_reservada' => 0,
                ]
            );

            // Generar Lote FEFO para trazabilidad
            ProductoLote::firstOrCreate(
                [
                    'producto_id' => $producto->id,
                    'deposito_id' => $depositoPrincipal->id,
                    'numero_lote' => 'LOT-' . date('Y') . '-' . str_pad((string) $producto->id, 4, '0', STR_PAD_LEFT),
                ],
                [
                    'fecha_fabricacion' => now()->subMonths(2)->toDateString(),
                    'fecha_vencimiento' => now()->addMonths(rand(3, 12))->toDateString(),
                    'cantidad_inicial' => 100,
                    'cantidad_disponible' => 100,
                    'costo_unitario' => $producto->costo_promedio,
                    'estado' => 'ACTIVO',
                ]
            );
        }

        // 6. Crear un Producto Combo de Demostración
        $catCombo = Categoria::where('codigo', 'CAT-COMB')->first();
        if ($catCombo && $productos->count() >= 3) {
            $comboProd = Producto::firstOrCreate(
                ['codigo_interno' => 'COMBO-FAMILIAR'],
                [
                    'codigo_barras' => '7590000000999',
                    'nombre' => 'Combo Familiar Básico Alimenticio',
                    'descripcion' => 'Kit que incluye 1 Harina, 1 Arroz y 1 Aceite con descuento especial',
                    'categoria_id' => $catCombo->id,
                    'unidad_medida_id' => $unidad->id,
                    'tipo_costeo' => 'PROMEDIO',
                    'costo_promedio' => 3.50,
                    'ultimo_costo' => 3.50,
                    'precio_venta_base' => 4.50,
                    'alicuota_iva' => 0.00,
                    'stock_minimo' => 5,
                    'stock_maximo' => 100,
                    'cuenta_inventario_codigo' => '1.1.03.01.001',
                    'cuenta_costo_codigo' => '5.1.01.01.001',
                    'cuenta_venta_codigo' => '4.1.01.01.001',
                    'activo' => true,
                ]
            );

            // Asignar los 3 primeros productos como componentes del combo
            for ($i = 0; $i < 3; $i++) {
                if (isset($productos[$i]) && $productos[$i]->id !== $comboProd->id) {
                    ProductoCombo::firstOrCreate(
                        [
                            'producto_padre_id' => $comboProd->id,
                            'producto_componente_id' => $productos[$i]->id,
                        ],
                        [
                            'cantidad_requerida' => 1.0000,
                        ]
                    );
                }
            }
        }

        // 7. Cuentas Bancarias de Tesorería
        $monedaVes = Moneda::where('codigo', 'VES')->first();
        $monedaUsd = Moneda::where('codigo', 'USD')->first();

        if ($monedaVes) {
            CuentaBancaria::firstOrCreate(
                ['numero_cuenta' => '0134-0001-00-1234567890'],
                [
                    'banco_nombre' => 'Banesco Banco Universal',
                    'tipo_cuenta' => 'CORRIENTE',
                    'moneda_id' => $monedaVes->id,
                    'saldo_actual' => 150000.00,
                    'cuenta_contable_codigo' => '1.1.01.02.001',
                    'activa' => true,
                ]
            );

            CuentaBancaria::firstOrCreate(
                ['numero_cuenta' => '0105-0002-00-0987654321'],
                [
                    'banco_nombre' => 'Banco Mercantil C.A.',
                    'tipo_cuenta' => 'CORRIENTE',
                    'moneda_id' => $monedaVes->id,
                    'saldo_actual' => 85000.00,
                    'cuenta_contable_codigo' => '1.1.01.02.002',
                    'activa' => true,
                ]
            );
        }

        if ($monedaUsd) {
            CuentaBancaria::firstOrCreate(
                ['numero_cuenta' => 'ZELLE-EMPRESA-PAGO'],
                [
                    'banco_nombre' => 'Cuenta Custodia Zelle / Chase USD',
                    'tipo_cuenta' => 'INTERNACIONAL',
                    'moneda_id' => $monedaUsd->id,
                    'saldo_actual' => 4500.00,
                    'cuenta_contable_codigo' => '1.1.01.01.002',
                    'activa' => true,
                ]
            );
        }
    }
}
