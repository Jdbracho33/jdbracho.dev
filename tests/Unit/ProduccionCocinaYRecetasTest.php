<?php

namespace Tests\Unit;

use App\Livewire\Restaurante\ProduccionCocina;
use App\Models\DetalleProduccionCocina;
use App\Models\ProduccionCocina as ModeloProduccionCocina;
use App\Models\Producto;
use App\Models\ProductoReceta;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ServicioRecetas;
use Exception;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * Suite de Pruebas Unitarias para el Módulo de Producción de Cocina,
 * Personal de Cocina (RBAC), Recetas por Lote/Rendimiento (ej. Arroz con Mortadela)
 * y Validación Estricta de Materiales Autorizados en Inventario.
 */
class ProduccionCocinaYRecetasTest extends TestCase
{
    /**
     * TEST 1: Configuración de Atributos Gastronómicos y Rendimiento en Producto.
     */
    public function test_producto_soporte_rendimiento_porciones(): void
    {
        $producto = new Producto();

        // Verificar que rendimiento_porciones esté en fillable
        $this->assertContains('rendimiento_porciones', $producto->getFillable());

        // Verificar casts
        $casts = $producto->getCasts();
        $this->assertArrayHasKey('rendimiento_porciones', $casts);
        $this->assertSame('decimal:2', $casts['rendimiento_porciones']);

        // Relación produccionesCocina
        $this->assertTrue(method_exists($producto, 'produccionesCocina'));
        $this->assertInstanceOf(HasMany::class, $producto->produccionesCocina());

        // Métodos de costo por lote y unitario
        $this->assertTrue(method_exists($producto, 'costoTeoricoLoteReceta'));
        $this->assertTrue(method_exists($producto, 'calcularCostoTeoricoReceta'));
    }

    /**
     * TEST 2: Ejemplo Exacto del Usuario:
     * De 1 kilo de arroz ($1.20), 3 kilos de mortadela ($2.50/kg = $7.50) y 1 aceite ($2.20)
     * salen 5 platos de arroz con mortadela.
     * Costo Total Lote: $1.20 + $7.50 + $2.20 = $10.90
     * Costo Unitario por Plato: $10.90 / 5 = $2.18
     */
    public function test_calculo_matematico_escandallo_ejemplo_usuario(): void
    {
        $insumoArroz = (new Producto([
            'nombre' => 'Arroz Blanco (Kg)',
            'costo_promedio' => 1.20,
            'tipo_producto' => Producto::TIPO_INSUMO,
        ]))->forceFill(['id' => 101]);

        $insumoMortadela = (new Producto([
            'nombre' => 'Mortadela Tapara (Kg)',
            'costo_promedio' => 2.50,
            'tipo_producto' => Producto::TIPO_INSUMO,
        ]))->forceFill(['id' => 102]);

        $insumoAceite = (new Producto([
            'nombre' => 'Aceite Vegetal 1L',
            'costo_promedio' => 2.20,
            'tipo_producto' => Producto::TIPO_INSUMO,
        ]))->forceFill(['id' => 103]);

        // Plato Arroz con Mortadela (Rendimiento: 5 platos)
        $plato = (new Producto([
            'nombre' => 'Plato de Arroz con Mortadela',
            'tipo_producto' => Producto::TIPO_RECETA,
            'rendimiento_porciones' => 5.00,
            'unidad_receta' => 'PLATO',
            'estacion_preparacion' => Producto::ESTACION_COCINA,
        ]))->forceFill(['id' => 201]);

        // Item 1: 1 Kg de Arroz
        $itemArroz = new ProductoReceta([
            'producto_padre_id' => 201,
            'insumo_id' => 101,
            'cantidad_requerida' => 1.0000,
            'merma_porcentaje' => 0.00,
        ]);
        $itemArroz->setRelation('insumo', $insumoArroz);
        $itemArroz->setRelation('productoPadre', $plato);

        // Item 2: 3 Kg de Mortadela
        $itemMortadela = new ProductoReceta([
            'producto_padre_id' => 201,
            'insumo_id' => 102,
            'cantidad_requerida' => 3.0000,
            'merma_porcentaje' => 0.00,
        ]);
        $itemMortadela->setRelation('insumo', $insumoMortadela);
        $itemMortadela->setRelation('productoPadre', $plato);

        // Item 3: 1 Unidad de Aceite
        $itemAceite = new ProductoReceta([
            'producto_padre_id' => 201,
            'insumo_id' => 103,
            'cantidad_requerida' => 1.0000,
            'merma_porcentaje' => 0.00,
        ]);
        $itemAceite->setRelation('insumo', $insumoAceite);
        $itemAceite->setRelation('productoPadre', $plato);

        // Asociar relación receta cargada en el plato
        $plato->setRelation('receta', new Collection([$itemArroz, $itemMortadela, $itemAceite]));

        // 1. Costo teórico de cada ingrediente en el lote
        $this->assertEqualsWithDelta(1.20, $itemArroz->costoTeorico(), 0.001);
        $this->assertEqualsWithDelta(7.50, $itemMortadela->costoTeorico(), 0.001);
        $this->assertEqualsWithDelta(2.20, $itemAceite->costoTeorico(), 0.001);

        // 2. Cantidad por porción individual (dividida entre rendimiento 5)
        $this->assertEqualsWithDelta(0.20, $itemArroz->cantidadPorPorcion(), 0.001); // 1kg / 5 = 0.20kg
        $this->assertEqualsWithDelta(0.60, $itemMortadela->cantidadPorPorcion(), 0.001); // 3kg / 5 = 0.60kg
        $this->assertEqualsWithDelta(0.20, $itemAceite->cantidadPorPorcion(), 0.001); // 1und / 5 = 0.20und

        // 3. Costo Total del Lote ($10.90)
        $costoLote = $plato->costoTeoricoLoteReceta();
        $this->assertEqualsWithDelta(10.90, $costoLote, 0.001);

        // 4. Costo Unitario por Plato ($10.90 / 5 = $2.18)
        $costoUnitario = $plato->calcularCostoTeoricoReceta();
        $this->assertEqualsWithDelta(2.18, $costoUnitario, 0.001);
    }

    /**
     * TEST 3: Escala Proporcional de Insumos Sugeridos en ServicioRecetas:
     * - Para 5 platos (1 tanda): 1kg arroz, 3kg mortadela, 1 aceite.
     * - Para 10 platos (2 tandas): 2kg arroz, 6kg mortadela, 2 aceite.
     * - Para 2.5 platos (media tanda): 0.5kg arroz, 1.5kg mortadela, 0.5 aceite.
     */
    public function test_servicio_recetas_calculo_insumos_sugeridos_escalado(): void
    {
        $servicio = app(ServicioRecetas::class);

        $insumoArroz = (new Producto([
            'nombre' => 'Arroz Blanco (Kg)',
            'codigo_interno' => 'INS-ARROZ',
            'costo_promedio' => 1.20,
            'tipo_producto' => Producto::TIPO_INSUMO,
        ]))->forceFill(['id' => 101]);

        $insumoMortadela = (new Producto([
            'nombre' => 'Mortadela Tapara (Kg)',
            'codigo_interno' => 'INS-MORTADELA',
            'costo_promedio' => 2.50,
            'tipo_producto' => Producto::TIPO_INSUMO,
        ]))->forceFill(['id' => 102]);

        $insumoAceite = (new Producto([
            'nombre' => 'Aceite Vegetal 1L',
            'codigo_interno' => 'INS-ACEITE',
            'costo_promedio' => 2.20,
            'tipo_producto' => Producto::TIPO_INSUMO,
        ]))->forceFill(['id' => 103]);

        $plato = (new Producto([
            'nombre' => 'Plato de Arroz con Mortadela',
            'tipo_producto' => Producto::TIPO_RECETA,
            'rendimiento_porciones' => 5.00,
        ]))->forceFill(['id' => 201]);

        $itemArroz = new ProductoReceta(['insumo_id' => 101, 'cantidad_requerida' => 1.0, 'merma_porcentaje' => 0.0]);
        $itemArroz->setRelation('insumo', $insumoArroz);

        $itemMortadela = new ProductoReceta(['insumo_id' => 102, 'cantidad_requerida' => 3.0, 'merma_porcentaje' => 0.0]);
        $itemMortadela->setRelation('insumo', $insumoMortadela);

        $itemAceite = new ProductoReceta(['insumo_id' => 103, 'cantidad_requerida' => 1.0, 'merma_porcentaje' => 0.0]);
        $itemAceite->setRelation('insumo', $insumoAceite);

        $plato->setRelation('receta', new Collection([$itemArroz, $itemMortadela, $itemAceite]));

        // Caso A: 5 platos (1 tanda)
        $sug5 = $servicio->calcularInsumosSugeridos($plato, 5.0);
        $this->assertCount(3, $sug5);
        $this->assertEqualsWithDelta(1.0, collect($sug5)->firstWhere('insumo_id', 101)['cantidad_sugerida'], 0.001);
        $this->assertEqualsWithDelta(3.0, collect($sug5)->firstWhere('insumo_id', 102)['cantidad_sugerida'], 0.001);
        $this->assertEqualsWithDelta(1.0, collect($sug5)->firstWhere('insumo_id', 103)['cantidad_sugerida'], 0.001);

        // Caso B: 10 platos (2 tandas)
        $sug10 = $servicio->calcularInsumosSugeridos($plato, 10.0);
        $this->assertEqualsWithDelta(2.0, collect($sug10)->firstWhere('insumo_id', 101)['cantidad_sugerida'], 0.001);
        $this->assertEqualsWithDelta(6.0, collect($sug10)->firstWhere('insumo_id', 102)['cantidad_sugerida'], 0.001);
        $this->assertEqualsWithDelta(2.0, collect($sug10)->firstWhere('insumo_id', 103)['cantidad_sugerida'], 0.001);

        // Caso C: 2.5 platos (0.5 tandas)
        $sug2_5 = $servicio->calcularInsumosSugeridos($plato, 2.5);
        $this->assertEqualsWithDelta(0.5, collect($sug2_5)->firstWhere('insumo_id', 101)['cantidad_sugerida'], 0.001);
        $this->assertEqualsWithDelta(1.5, collect($sug2_5)->firstWhere('insumo_id', 102)['cantidad_sugerida'], 0.001);
        $this->assertEqualsWithDelta(0.5, collect($sug2_5)->firstWhere('insumo_id', 103)['cantidad_sugerida'], 0.001);
    }

    /**
     * TEST 4: Regla Estricta: Rechazo si se intenta reportar un ingrediente ajeno
     * que NO forma parte de la lista de ingredientes autorizados de la receta.
     */
    public function test_servicio_recetas_rechazo_estricto_ingrediente_ajeno(): void
    {
        $servicio = app(ServicioRecetas::class);

        $plato = (new Producto([
            'nombre' => 'Plato de Arroz con Mortadela',
            'tipo_producto' => Producto::TIPO_RECETA,
            'rendimiento_porciones' => 5.00,
        ]))->forceFill(['id' => 301]);

        $insumoArroz = (new Producto(['nombre' => 'Arroz Blanco']))->forceFill(['id' => 101]);
        $itemArroz = new ProductoReceta(['insumo_id' => 101, 'cantidad_requerida' => 1.0, 'merma_porcentaje' => 0.0]);
        $itemArroz->setRelation('insumo', $insumoArroz);

        $plato->setRelation('receta', new Collection([$itemArroz]));

        // Intento de reportar insumo ID 999 (No autorizado en la receta)
        $insumosReportados = [
            ['insumo_id' => 101, 'cantidad_consumida' => 1.0],
            ['insumo_id' => 999, 'cantidad_consumida' => 0.5], // Intruso
        ];

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('no pertenece a la lista de ingredientes autorizados');

        $servicio->registrarProduccionCocina(
            producto: $plato,
            porcionesProducidas: 5.0,
            insumosConsumidos: $insumosReportados,
            depositoId: 1,
            cocineroId: 1
        );
    }

    /**
     * TEST 5: Validación de Porciones Mayor a Cero y Tipo Receta Requerido.
     */
    public function test_servicio_recetas_validacion_porciones_y_tipo_receta(): void
    {
        $servicio = app(ServicioRecetas::class);

        $plato = new Producto([
            'nombre' => 'Refresco de Lata',
            'tipo_producto' => Producto::TIPO_SIMPLE,
        ]);

        // Intento con porciones <= 0
        try {
            $servicio->registrarProduccionCocina($plato, 0.0, [], 1, 1);
            $this->fail('Debió lanzar excepción por porciones cero');
        } catch (Exception $e) {
            $this->assertStringContainsString('mayor a cero', $e->getMessage());
        }

        // Intento con producto no tipo RECETA
        try {
            $servicio->registrarProduccionCocina($plato, 5.0, [], 1, 1);
            $this->fail('Debió lanzar excepción por producto no receta');
        } catch (Exception $e) {
            $this->assertStringContainsString('no está configurado como un platillo tipo RECETA', $e->getMessage());
        }
    }

    /**
     * TEST 6: Modelos ProduccionCocina y DetalleProduccionCocina:
     * Fillables, Casts y Relaciones Eloquent.
     */
    public function test_modelos_produccion_cocina_y_detalle_estructura(): void
    {
        $produccion = new ModeloProduccionCocina();
        $this->assertContains('correlativo', $produccion->getFillable());
        $this->assertContains('producto_id', $produccion->getFillable());
        $this->assertContains('deposito_id', $produccion->getFillable());
        $this->assertContains('cocinero_id', $produccion->getFillable());
        $this->assertContains('porciones_producidas', $produccion->getFillable());
        $this->assertContains('costo_total', $produccion->getFillable());
        $this->assertContains('costo_unitario', $produccion->getFillable());

        $this->assertInstanceOf(BelongsTo::class, $produccion->producto());
        $this->assertInstanceOf(BelongsTo::class, $produccion->deposito());
        $this->assertInstanceOf(BelongsTo::class, $produccion->cocinero());
        $this->assertInstanceOf(HasMany::class, $produccion->detalles());

        $detalle = new DetalleProduccionCocina();
        $this->assertContains('produccion_cocina_id', $detalle->getFillable());
        $this->assertContains('insumo_id', $detalle->getFillable());
        $this->assertContains('cantidad_sugerida', $detalle->getFillable());
        $this->assertContains('cantidad_consumida', $detalle->getFillable());
        $this->assertContains('costo_unitario', $detalle->getFillable());
        $this->assertContains('subtotal_costo', $detalle->getFillable());

        $this->assertInstanceOf(BelongsTo::class, $detalle->produccion());
        $this->assertInstanceOf(BelongsTo::class, $detalle->insumo());
    }

    /**
     * TEST 7: Métodos de CRUD de Recetas en ServicioRecetas (guardarReceta y eliminarReceta).
     */
    public function test_servicio_recetas_soporte_crud(): void
    {
        $servicio = app(ServicioRecetas::class);

        $this->assertTrue(method_exists($servicio, 'guardarReceta'));
        $this->assertTrue(method_exists($servicio, 'eliminarReceta'));
        $this->assertTrue(method_exists($servicio, 'registrarProduccionCocina'));
        $this->assertTrue(method_exists($servicio, 'calcularInsumosSugeridos'));
    }

    /**
     * TEST 8: Componente Livewire ProduccionCocina: métodos y atributos requeridos.
     */
    public function test_componente_livewire_produccion_cocina_metodos(): void
    {
        $this->assertTrue(method_exists(ProduccionCocina::class, 'cambiarPestana'));
        $this->assertTrue(method_exists(ProduccionCocina::class, 'seleccionarPlato'));
        $this->assertTrue(method_exists(ProduccionCocina::class, 'actualizarCantidadConsumida'));
        $this->assertTrue(method_exists(ProduccionCocina::class, 'reportarProduccion'));
        $this->assertTrue(method_exists(ProduccionCocina::class, 'abrirModalNuevaReceta'));
        $this->assertTrue(method_exists(ProduccionCocina::class, 'abrirModalEditarReceta'));
        $this->assertTrue(method_exists(ProduccionCocina::class, 'agregarInsumoReceta'));
        $this->assertTrue(method_exists(ProduccionCocina::class, 'eliminarInsumoReceta'));
        $this->assertTrue(method_exists(ProduccionCocina::class, 'guardarReceta'));
        $this->assertTrue(method_exists(ProduccionCocina::class, 'eliminarReceta'));
    }

    /**
     * TEST 9: Archivo de Migración de Producción de Cocina y Rendimiento existe y compila.
     */
    public function test_migracion_produccion_cocina_valida(): void
    {
        $migrationFile = base_path('database/migrations/2026_01_01_000037_crear_modulo_produccion_cocina_y_rendimiento_recetas.php');
        $this->assertFileExists($migrationFile);

        $migration = require $migrationFile;
        $this->assertTrue(is_object($migration));
        $this->assertTrue(method_exists($migration, 'up'));
        $this->assertTrue(method_exists($migration, 'down'));
    }
}
