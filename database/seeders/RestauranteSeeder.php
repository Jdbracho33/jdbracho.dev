<?php

namespace Database\Seeders;

use App\Models\Mesa;
use App\Models\ZonaSalon;
use Illuminate\Database\Seeder;

class RestauranteSeeder extends Seeder
{
    public function run(): void
    {
        // Activar modo híbrido (Comercio + Restaurante) en la configuración del sistema
        try {
            $config = \App\Models\ConfiguracionSistema::obtener();
            $config->update(['modo_operacion' => \App\Models\ConfiguracionSistema::MODO_HIBRIDO]);
        } catch (\Throwable $e) {}

        // 1. Zona: Salón Principal
        $salon = ZonaSalon::firstOrCreate(
            ['nombre' => 'Salón Principal'],
            ['orden' => 1, 'activo' => true]
        );

        $mesasSalon = [
            ['codigo_nombre' => 'Mesa 01', 'capacidad' => 4, 'posicion_x' => 1, 'posicion_y' => 1],
            ['codigo_nombre' => 'Mesa 02', 'capacidad' => 4, 'posicion_x' => 2, 'posicion_y' => 1],
            ['codigo_nombre' => 'Mesa 03', 'capacidad' => 6, 'posicion_x' => 3, 'posicion_y' => 1],
            ['codigo_nombre' => 'Mesa 04', 'capacidad' => 4, 'posicion_x' => 1, 'posicion_y' => 2],
            ['codigo_nombre' => 'Mesa 05', 'capacidad' => 4, 'posicion_x' => 2, 'posicion_y' => 2],
            ['codigo_nombre' => 'Mesa 06', 'capacidad' => 8, 'posicion_x' => 3, 'posicion_y' => 2],
        ];

        foreach ($mesasSalon as $m) {
            Mesa::firstOrCreate(
                ['zona_id' => $salon->id, 'codigo_nombre' => $m['codigo_nombre']],
                [
                    'capacidad' => $m['capacidad'],
                    'estado' => Mesa::ESTADO_LIBRE,
                    'posicion_x' => $m['posicion_x'],
                    'posicion_y' => $m['posicion_y'],
                    'activo' => true,
                ]
            );
        }

        // 2. Zona: Terraza Exterior
        $terraza = ZonaSalon::firstOrCreate(
            ['nombre' => 'Terraza Exterior'],
            ['orden' => 2, 'activo' => true]
        );

        $mesasTerraza = [
            ['codigo_nombre' => 'Mesa T-01', 'capacidad' => 4, 'posicion_x' => 1, 'posicion_y' => 1],
            ['codigo_nombre' => 'Mesa T-02', 'capacidad' => 4, 'posicion_x' => 2, 'posicion_y' => 1],
            ['codigo_nombre' => 'Mesa T-03', 'capacidad' => 4, 'posicion_x' => 3, 'posicion_y' => 1],
            ['codigo_nombre' => 'Mesa T-04', 'capacidad' => 6, 'posicion_x' => 4, 'posicion_y' => 1],
        ];

        foreach ($mesasTerraza as $m) {
            Mesa::firstOrCreate(
                ['zona_id' => $terraza->id, 'codigo_nombre' => $m['codigo_nombre']],
                [
                    'capacidad' => $m['capacidad'],
                    'estado' => Mesa::ESTADO_LIBRE,
                    'posicion_x' => $m['posicion_x'],
                    'posicion_y' => $m['posicion_y'],
                    'activo' => true,
                ]
            );
        }

        // 3. Zona: Barra & Coctelería
        $barra = ZonaSalon::firstOrCreate(
            ['nombre' => 'Barra & Coctelería'],
            ['orden' => 3, 'activo' => true]
        );

        $mesasBarra = [
            ['codigo_nombre' => 'Puesto B-01', 'capacidad' => 2, 'posicion_x' => 1, 'posicion_y' => 1],
            ['codigo_nombre' => 'Puesto B-02', 'capacidad' => 2, 'posicion_x' => 2, 'posicion_y' => 1],
            ['codigo_nombre' => 'Puesto B-03', 'capacidad' => 2, 'posicion_x' => 3, 'posicion_y' => 1],
            ['codigo_nombre' => 'Puesto B-04', 'capacidad' => 2, 'posicion_x' => 4, 'posicion_y' => 1],
        ];

        foreach ($mesasBarra as $m) {
            Mesa::firstOrCreate(
                ['zona_id' => $barra->id, 'codigo_nombre' => $m['codigo_nombre']],
                [
                    'capacidad' => $m['capacidad'],
                    'estado' => Mesa::ESTADO_LIBRE,
                    'posicion_x' => $m['posicion_x'],
                    'posicion_y' => $m['posicion_y'],
                    'activo' => true,
                ]
            );
        }

        // 4. Receta de Demostración: "Arroz con Mortadela" (Rendimiento: 5 platos a partir de 1kg Arroz, 3kg Mortadela y 1 Aceite)
        $this->sembrarRecetaArrozConMortadela();
    }

    private function sembrarRecetaArrozConMortadela(): void
    {
        $catAlim = \App\Models\Categoria::firstOrCreate(
            ['codigo' => 'CAT-ALIM'],
            ['nombre' => 'Alimentos y Víveres', 'descripcion' => 'Materias primas e ingredientes']
        );

        $catPlatos = \App\Models\Categoria::firstOrCreate(
            ['codigo' => 'CAT-PLAT'],
            ['nombre' => 'Platillos y Cocina Caliente', 'descripcion' => 'Platos preparados en cocina bajo receta']
        );

        $unidadKg = \App\Models\UnidadMedida::firstOrCreate(
            ['abreviatura' => 'KG'],
            ['nombre' => 'Kilogramo', 'factor_conversion_base' => 1.0, 'es_unidad_base' => true, 'es_pesable' => true]
        );

        $unidadUnd = \App\Models\UnidadMedida::firstOrCreate(
            ['abreviatura' => 'UND'],
            ['nombre' => 'Unidad', 'factor_conversion_base' => 1.0, 'es_unidad_base' => true, 'es_pesable' => false]
        );

        // Insumo 1: Arroz Blanco (1 Kg)
        $insumoArroz = \App\Models\Producto::firstOrCreate(
            ['codigo_interno' => 'INS-ARROZ'],
            [
                'codigo_barras' => '759000000101',
                'nombre' => 'Arroz Blanco Grano Entero (Kg)',
                'descripcion' => 'Materia prima de cocina para guarniciones y platos fuertes',
                'categoria_id' => $catAlim->id,
                'unidad_medida_id' => $unidadKg->id,
                'tipo_producto' => \App\Models\Producto::TIPO_INSUMO,
                'costo_promedio' => 1.20,
                'ultimo_costo' => 1.20,
                'precio_venta_base' => 1.80,
                'alicuota_iva' => 0.00,
                'es_pesable' => true,
                'activo' => true,
            ]
        );

        // Insumo 2: Mortadela de Carne (Kg)
        $insumoMortadela = \App\Models\Producto::firstOrCreate(
            ['codigo_interno' => 'INS-MORTADELA'],
            [
                'codigo_barras' => '759000000102',
                'nombre' => 'Mortadela Tapara Especial (Kg)',
                'descripcion' => 'Embutido cárnico para cocción y preparaciones calientes',
                'categoria_id' => $catAlim->id,
                'unidad_medida_id' => $unidadKg->id,
                'tipo_producto' => \App\Models\Producto::TIPO_INSUMO,
                'costo_promedio' => 2.50,
                'ultimo_costo' => 2.50,
                'precio_venta_base' => 3.50,
                'alicuota_iva' => 0.00,
                'es_pesable' => true,
                'activo' => true,
            ]
        );

        // Insumo 3: Aceite Vegetal (1 Litro / Unidad)
        $insumoAceite = \App\Models\Producto::firstOrCreate(
            ['codigo_interno' => 'INS-ACEITE'],
            [
                'codigo_barras' => '759000000103',
                'nombre' => 'Aceite Vegetal Comestible 1L',
                'descripcion' => 'Aceite vegetal para sofreír y cocinar',
                'categoria_id' => $catAlim->id,
                'unidad_medida_id' => $unidadUnd->id,
                'tipo_producto' => \App\Models\Producto::TIPO_INSUMO,
                'costo_promedio' => 2.20,
                'ultimo_costo' => 2.20,
                'precio_venta_base' => 3.00,
                'alicuota_iva' => 0.00,
                'es_pesable' => false,
                'activo' => true,
            ]
        );

        // Asignar stock suficiente de los 3 insumos en el depósito principal
        $depositoPrincipal = \App\Models\Deposito::where('es_principal', true)->first() ?? \App\Models\Deposito::first();
        if ($depositoPrincipal) {
            foreach ([$insumoArroz, $insumoMortadela, $insumoAceite] as $insumo) {
                \App\Models\InventarioDeposito::updateOrCreate(
                    ['producto_id' => $insumo->id, 'deposito_id' => $depositoPrincipal->id],
                    ['cantidad_disponible' => 100.00, 'cantidad_reservada' => 0.00]
                );
            }
        }

        // Platillo: Arroz con Mortadela (Rendimiento: 5 platos)
        $plato = \App\Models\Producto::firstOrCreate(
            ['codigo_interno' => 'REC-ARROZ-MORTADELA'],
            [
                'codigo_barras' => '759000000201',
                'nombre' => 'Plato de Arroz con Mortadela',
                'descripcion' => 'Deliciosa preparación criolla de arroz graneado sofrito con cubos de mortadela fresca. Rendimiento: 5 platos por tanda.',
                'categoria_id' => $catPlatos->id,
                'unidad_medida_id' => $unidadUnd->id,
                'tipo_producto' => \App\Models\Producto::TIPO_RECETA,
                'estacion_preparacion' => \App\Models\Producto::ESTACION_COCINA,
                'unidad_receta' => 'PLATO',
                'rendimiento_porciones' => 5.00,
                'costo_promedio' => 2.18, // (1*1.20 + 3*2.50 + 1*2.20) = 10.90 / 5 = 2.18 por plato
                'ultimo_costo' => 2.18,
                'precio_venta_base' => 4.50,
                'alicuota_iva' => 0.00,
                'es_pesable' => false,
                'activo' => true,
            ]
        );

        // Formulación de Ingredientes para el lote (1kg Arroz, 3kg Mortadela, 1 Aceite => 5 platos)
        \App\Models\ProductoReceta::updateOrCreate(
            ['producto_padre_id' => $plato->id, 'insumo_id' => $insumoArroz->id],
            ['cantidad_requerida' => 1.0000, 'merma_porcentaje' => 0.00]
        );

        \App\Models\ProductoReceta::updateOrCreate(
            ['producto_padre_id' => $plato->id, 'insumo_id' => $insumoMortadela->id],
            ['cantidad_requerida' => 3.0000, 'merma_porcentaje' => 0.00]
        );

        \App\Models\ProductoReceta::updateOrCreate(
            ['producto_padre_id' => $plato->id, 'insumo_id' => $insumoAceite->id],
            ['cantidad_requerida' => 1.0000, 'merma_porcentaje' => 0.00]
        );

        // Recalcular costo unitario exacto
        $plato->costo_promedio = $plato->calcularCostoTeoricoReceta();
        $plato->save();
    }
}
