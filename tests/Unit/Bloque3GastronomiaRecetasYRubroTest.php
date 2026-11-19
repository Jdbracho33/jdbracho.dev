<?php

namespace Tests\Unit;

use App\Livewire\Admin\GestionEmpresa;
use App\Livewire\Admin\GestionProductos;
use App\Models\ConfiguracionSistema;
use App\Models\Producto;
use App\Models\ProductoReceta;
use App\Services\ServicioRecetas;
use Tests\TestCase;

/**
 * Suite de Pruebas Unitarias para el Bloque 3:
 * - Selector Global de Rubro (modo_operacion: COMERCIO, RESTAURANTE, HIBRIDO).
 * - Extensión Gastronómica en Catálogo (tipo_producto, estacion_preparacion, unidad_receta).
 * - Modelo y Relaciones de Escandallo / Recetas (ProductoReceta con merma porcentual).
 * - Motor Transaccional de Descuento Proporcional de Insumos (ServicioRecetas).
 * - Componentes Livewire GestionEmpresa y GestionProductos con Recetas.
 */
class Bloque3GastronomiaRecetasYRubroTest extends TestCase
{
    /**
     * TEST 1: Configuración de Rubro en ConfiguracionSistema.
     */
    public function test_configuracion_sistema_modo_operacion_y_gastronomia(): void
    {
        $config = new ConfiguracionSistema();

        // Verificar constantes
        $this->assertSame('COMERCIO', ConfiguracionSistema::MODO_COMERCIO);
        $this->assertSame('RESTAURANTE', ConfiguracionSistema::MODO_RESTAURANTE);
        $this->assertSame('HIBRIDO', ConfiguracionSistema::MODO_HIBRIDO);

        // Modo Comercio por defecto
        $config->modo_operacion = ConfiguracionSistema::MODO_COMERCIO;
        $this->assertFalse($config->esModoRestaurante());
        $this->assertFalse($config->esModoHibrido());
        $this->assertFalse($config->soportaRestaurante());

        // Modo Restaurante
        $config->modo_operacion = ConfiguracionSistema::MODO_RESTAURANTE;
        $this->assertTrue($config->esModoRestaurante());
        $this->assertFalse($config->esModoHibrido());
        $this->assertTrue($config->soportaRestaurante());

        // Modo Híbrido
        $config->modo_operacion = ConfiguracionSistema::MODO_HIBRIDO;
        $this->assertFalse($config->esModoRestaurante());
        $this->assertTrue($config->esModoHibrido());
        $this->assertTrue($config->soportaRestaurante());

        // Campos en fillable
        $this->assertContains('modo_operacion', $config->getFillable());
        $this->assertContains('porcentaje_servicio', $config->getFillable());
        $this->assertContains('cobrar_servicio_por_defecto', $config->getFillable());
        $this->assertContains('imprimir_comanda_cocina', $config->getFillable());
    }

    /**
     * TEST 2: Extensión de Producto para Recetas, Insumos y Estaciones.
     */
    public function test_producto_extension_gastronomica_y_constantes(): void
    {
        $producto = new Producto();

        // Constantes de tipos y estaciones
        $this->assertSame('SIMPLE', Producto::TIPO_SIMPLE);
        $this->assertSame('COMBO', Producto::TIPO_COMBO);
        $this->assertSame('RECETA', Producto::TIPO_RECETA);
        $this->assertSame('INSUMO', Producto::TIPO_INSUMO);

        $this->assertSame('NINGUNA', Producto::ESTACION_NINGUNA);
        $this->assertSame('COCINA', Producto::ESTACION_COCINA);
        $this->assertSame('BARRA', Producto::ESTACION_BARRA);

        $this->assertSame('UNIDAD', Producto::UNIDAD_RECETA_UNIDAD);
        $this->assertSame('GRAMO', Producto::UNIDAD_RECETA_GRAMO);
        $this->assertSame('MILILITRO', Producto::UNIDAD_RECETA_MILILITRO);

        // Campos en fillable
        $this->assertContains('tipo_producto', $producto->getFillable());
        $this->assertContains('estacion_preparacion', $producto->getFillable());
        $this->assertContains('unidad_receta', $producto->getFillable());

        // Métodos de evaluación de tipo
        $producto->tipo_producto = Producto::TIPO_RECETA;
        $this->assertTrue($producto->esReceta());
        $this->assertFalse($producto->esInsumo());

        $producto->tipo_producto = Producto::TIPO_INSUMO;
        $this->assertFalse($producto->esReceta());
        $this->assertTrue($producto->esInsumo());

        // Relaciones Eloquent
        $this->assertTrue(method_exists($producto, 'receta'));
        $this->assertTrue(method_exists($producto, 'recetasDondeEsInsumo'));
    }

    /**
     * TEST 3: Modelo ProductoReceta - Cálculo de Merma y Costo Teórico.
     */
    public function test_producto_receta_calculo_merma_y_costo(): void
    {
        $insumo = new Producto([
            'costo_promedio' => 5.00, // $5 por Kg
        ]);

        $itemReceta = new ProductoReceta([
            'cantidad_requerida' => 0.2500, // 250 gramos
            'merma_porcentaje' => 10.00, // 10% de merma en cocción
        ]);
        $itemReceta->setRelation('insumo', $insumo);

        // 250g con 10% de merma requiere 250 * 1.10 = 275g (0.2750 Kg)
        $this->assertSame(0.275, $itemReceta->cantidadConMerma());

        // Costo teórico: 0.275 Kg * $5.00 = $1.375
        $this->assertSame(1.375, $itemReceta->costoTeorico());

        // Sin merma
        $itemRecetaSinMerma = new ProductoReceta([
            'cantidad_requerida' => 1.0000,
            'merma_porcentaje' => 0.00,
        ]);
        $itemRecetaSinMerma->setRelation('insumo', $insumo);

        $this->assertSame(1.0, $itemRecetaSinMerma->cantidadConMerma());
        $this->assertSame(5.0, $itemRecetaSinMerma->costoTeorico());
    }

    /**
     * TEST 4: ServicioRecetas - Motor de Escandallos y Precios Sugeridos.
     */
    public function test_servicio_recetas_metodos_y_precios_sugeridos(): void
    {
        $servicio = app(ServicioRecetas::class);
        $this->assertInstanceOf(ServicioRecetas::class, $servicio);

        // Verificar métodos transaccionales requeridos
        $this->assertTrue(method_exists($servicio, 'descontarInsumosPorVenta'));
        $this->assertTrue(method_exists($servicio, 'revertirInsumosPorAnulacion'));
        $this->assertTrue(method_exists($servicio, 'verificarDisponibilidadInsumos'));
        $this->assertTrue(method_exists($servicio, 'calcularCostoTeorico'));
        $this->assertTrue(method_exists($servicio, 'sugerirPrecioVenta'));

        // Probar sugerencia de precio con margen
        $plato = new Producto([
            'tipo_producto' => Producto::TIPO_RECETA,
            'costo_promedio' => 4.00, // Costo teórico base
            'precio_venta_base' => 6.00,
        ]);

        // Sin ingredientes en memoria unitaria, costo teórico = costo_promedio (4.0)
        // Con margen 50%, precio sugerido = 4.0 * 1.50 = 6.00
        $precioSugerido = $servicio->sugerirPrecioVenta($plato, 50.0);
        $this->assertSame(6.00, $precioSugerido);
    }

    /**
     * TEST 5: Componente Livewire GestionEmpresa - Soporte de Rubro Gastronómico.
     */
    public function test_gestion_empresa_soporte_modo_operacion(): void
    {
        $componente = new GestionEmpresa();

        $this->assertSame('COMERCIO', $componente->modoOperacion);
        $this->assertSame(10.00, $componente->porcentajeServicio);
        $this->assertFalse($componente->cobrarServicioPorDefecto);
        $this->assertTrue($componente->imprimirComandaCocina);
    }

    /**
     * TEST 6: Componente Livewire GestionProductos - Gestión de Recetas en Memoria.
     */
    public function test_gestion_productos_soporte_recetas_interactivas(): void
    {
        $componente = new GestionProductos();

        $this->assertSame('SIMPLE', $componente->tipo_producto);
        $this->assertSame('NINGUNA', $componente->estacion_preparacion);
        $this->assertSame('UNIDAD', $componente->unidad_receta);
        $this->assertSame([], $componente->recetaIngredientes);

        // Simular adición de ingredientes en memoria
        $componente->recetaIngredientes[] = [
            'id' => null,
            'insumo_id' => 1,
            'nombre' => 'Carne Molida Especial',
            'codigo_interno' => 'INS-001',
            'unidad' => 'Kg',
            'costo_unitario' => 6.00,
            'cantidad_requerida' => 0.200, // 200 gramos
            'merma_porcentaje' => 10.0, // 10%
            'costo_subtotal' => 1.32,
        ];

        $componente->recetaIngredientes[] = [
            'id' => null,
            'insumo_id' => 2,
            'nombre' => 'Pan de Hamburguesa Brioche',
            'codigo_interno' => 'INS-002',
            'unidad' => 'UND',
            'costo_unitario' => 0.50,
            'cantidad_requerida' => 1.0,
            'merma_porcentaje' => 0.0,
            'costo_subtotal' => 0.50,
        ];

        $componente->tipo_producto = 'RECETA';
        $componente->margenGananciaPorcentaje = 50.0;
        $componente->recalcularCostoDesdeReceta();

        // Costo = 1.32 + 0.50 = 1.82
        $this->assertSame(1.82, $componente->costo_promedio);
        // Precio venta con 50% margen = 1.82 * 1.5 = 2.73
        $this->assertSame(2.73, $componente->precio_venta_base);

        // Eliminar ingrediente
        $componente->eliminarIngredienteReceta(1);
        $this->assertCount(1, $componente->recetaIngredientes);
        $this->assertSame(1.32, $componente->costo_promedio);
    }
}
