<?php

namespace Tests\Unit;

use App\Livewire\Admin\GestionPrecios;
use App\Livewire\Admin\GestionProductos;
use App\Livewire\PuntoVenta;
use App\Models\DetalleCotizacion;
use App\Models\DetalleFactura;
use App\Models\InventarioDeposito;
use App\Models\Producto;
use App\Models\ProductoCombo;
use App\Models\ProductoComboItem;
use App\Models\ProductoPresentacion;
use App\Models\UnidadMedida;
use App\Services\KardexInventarioService;
use App\Services\ServicioFacturacion;
use App\Services\ServicioImpresionFiscal;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class Bloque6CombosYMayorDetalTest extends TestCase
{
    /**
     * Test 1: Modelos y Relaciones Eloquent para Combos y Presentaciones Mayoristas
     */
    public function test_modelos_y_relaciones_eloquent_combos_y_presentaciones(): void
    {
        // ProductoComboItem
        $this->assertTrue(class_exists(ProductoComboItem::class));
        $refComboItem = new ReflectionClass(ProductoComboItem::class);
        $this->assertTrue($refComboItem->hasMethod('combo'));
        $this->assertTrue($refComboItem->hasMethod('componente'));

        // ProductoPresentacion
        $this->assertTrue(class_exists(ProductoPresentacion::class));
        $refPres = new ReflectionClass(ProductoPresentacion::class);
        $this->assertTrue($refPres->hasMethod('producto'));
        $this->assertTrue($refPres->hasMethod('obtenerPorcentajeAhorro'));

        // Producto
        $refProd = new ReflectionClass(Producto::class);
        $this->assertTrue($refProd->hasMethod('componentesCombo'));
        $this->assertTrue($refProd->hasMethod('combosDondePertenece'));
        $this->assertTrue($refProd->hasMethod('presentaciones'));
        $this->assertTrue($refProd->hasMethod('presentacionMayorPrincipal'));
        $this->assertTrue($refProd->hasMethod('esCombo'));
        $this->assertTrue($refProd->hasMethod('obtenerStockDisponibleEnDeposito'));
        $this->assertTrue($refProd->hasMethod('recalcularCostoCombo'));

        // DetalleFactura y DetalleCotizacion
        $refDetFactura = new ReflectionClass(DetalleFactura::class);
        $this->assertTrue($refDetFactura->hasMethod('presentacion'));

        $refDetCotizacion = new ReflectionClass(DetalleCotizacion::class);
        $this->assertTrue($refDetCotizacion->hasMethod('presentacion'));
    }

    /**
     * Test 2: Cálculo de ahorro porcentual y precios bidireccionales en ProductoPresentacion
     */
    public function test_presentacion_mayorista_precios_y_porcentaje_ahorro(): void
    {
        $producto = new Producto();
        $producto->precio_venta_base = 2.0000; // $2 detal

        $pres = new ProductoPresentacion();
        $pres->setRelation('producto', $producto);
        $pres->nombre = 'Bulto x 12';
        $pres->unidades_por_paquete = 12.0;
        $pres->precio_paquete_usd = 18.00;

        // Unidades por paquete y precio unitario calculado automáticamente
        $this->assertEquals(12.0, (float) $pres->unidades_por_paquete);
        $this->assertEquals(18.00, (float) $pres->precio_paquete_usd);
        $this->assertEquals(1.50, (float) $pres->precio_unitario_usd);

        // Ahorro: (2.00 - 1.50) / 2.00 = 25.0%
        $ahorro = $pres->obtenerPorcentajeAhorro();
        $this->assertEquals(25.0, $ahorro);
    }

    /**
     * Test 3: Lógica de Stock Virtual Armable para Combos
     */
    public function test_logica_stock_virtual_armable_combos(): void
    {
        $combo = new Producto();
        $combo->es_combo = true;

        // Si no tiene componentes cargados ni en BD, debe retornar 0.0 sin fallar
        $stock = $combo->obtenerStockDisponibleEnDeposito(1);
        $this->assertEquals(0.0, $stock);
        $this->assertTrue($combo->esCombo());

        // Simular componentes cargados en memoria
        $comp1 = new Producto();
        $inv1 = new InventarioDeposito();
        $inv1->deposito_id = 1;
        $inv1->cantidad_disponible = 10.0;
        $comp1->setRelation('existencias', collect([$inv1]));

        $comp2 = new Producto();
        $inv2 = new InventarioDeposito();
        $inv2->deposito_id = 1;
        $inv2->cantidad_disponible = 25.0;
        $comp2->setRelation('existencias', collect([$inv2]));

        $item1 = new ProductoComboItem();
        $item1->cantidad = 2.0;
        $item1->setRelation('componente', $comp1);

        $item2 = new ProductoComboItem();
        $item2->cantidad = 5.0;
        $item2->setRelation('componente', $comp2);

        $combo->setRelation('componentesCombo', collect([$item1, $item2]));

        // min( floor(10/2), floor(25/5) ) = 5.0
        $armables = $combo->obtenerStockDisponibleEnDeposito(1);
        $this->assertEquals(5.0, $armables);

        // Si comp1 tiene 3 de existencia -> floor(3/2) = 1.0
        $inv1->cantidad_disponible = 3.0;
        $armablesReducido = $combo->obtenerStockDisponibleEnDeposito(1);
        $this->assertEquals(1.0, $armablesReducido);

        // Si no es combo, delega a stockEnDeposito
        $prodSimple = new Producto();
        $prodSimple->es_combo = false;
        $invSimple = new InventarioDeposito();
        $invSimple->deposito_id = 1;
        $invSimple->cantidad_disponible = 42.0;
        $prodSimple->setRelation('existencias', collect([$invSimple]));
        $this->assertFalse($prodSimple->esCombo());
        $this->assertEquals(42.0, $prodSimple->obtenerStockDisponibleEnDeposito(1));
    }

    /**
     * Test 4: PuntoVenta cuenta con métodos de escáner dual, agregar mayor y alternar fila
     */
    public function test_punto_venta_metodos_dual_y_alternar_fila(): void
    {
        $refPOS = new ReflectionClass(PuntoVenta::class);

        $this->assertTrue($refPOS->hasMethod('agregarProducto'));
        $this->assertTrue($refPOS->hasMethod('agregarPresentacionMayor'));
        $this->assertTrue($refPOS->hasMethod('alternarModoVentaLinea'));
        $this->assertTrue($refPOS->hasMethod('escanearOCargarPrimero'));

        $metodoMayor = $refPOS->getMethod('agregarPresentacionMayor');
        $this->assertGreaterThanOrEqual(1, $metodoMayor->getNumberOfParameters());

        $metodoAlternar = $refPOS->getMethod('alternarModoVentaLinea');
        $this->assertEquals(1, $metodoAlternar->getNumberOfParameters());
    }

    /**
     * Test 5: GestionProductos posee gestión de combos y presentaciones con cálculo bidireccional
     */
    public function test_gestion_productos_combos_y_presentaciones(): void
    {
        $refGP = new ReflectionClass(GestionProductos::class);

        // Propiedades de combos y mayor
        $this->assertTrue($refGP->hasProperty('es_combo'));
        $this->assertTrue($refGP->hasProperty('componentesCombo'));
        $this->assertTrue($refGP->hasProperty('presentacionesMayor'));
        $this->assertTrue($refGP->hasProperty('busquedaComponente'));

        // Métodos de gestión
        $this->assertTrue($refGP->hasMethod('agregarComponenteCombo'));
        $this->assertTrue($refGP->hasMethod('eliminarComponenteCombo'));
        $this->assertTrue($refGP->hasMethod('actualizarCantidadComponente'));
        $this->assertTrue($refGP->hasMethod('recalcularCostoDesdeComponentes'));
        $this->assertTrue($refGP->hasMethod('agregarPresentacionMayor'));
        $this->assertTrue($refGP->hasMethod('eliminarPresentacionMayor'));
        $this->assertTrue($refGP->hasMethod('actualizarPrecioPaqueteMayor'));
        $this->assertTrue($refGP->hasMethod('actualizarPrecioUnitarioMayor'));
        $this->assertTrue($refGP->hasMethod('actualizarUnidadesPaqueteMayor'));

        // Instanciar componente y verificar cálculo bidireccional
        $componente = new GestionProductos();
        $componente->precio_venta_base = 2.00;
        $componente->agregarPresentacionMayor();

        $this->assertCount(1, $componente->presentacionesMayor);
        $this->assertEquals(24.0, (float) $componente->presentacionesMayor[0]['unidades_por_paquete']);

        // Cambiar precio paquete a $24.00 -> Precio unitario debe ser $1.00
        $componente->actualizarPrecioPaqueteMayor(0, 24.00);
        $this->assertEquals(24.00, (float) $componente->presentacionesMayor[0]['precio_paquete_usd']);
        $this->assertEquals(1.00, (float) $componente->presentacionesMayor[0]['precio_unitario_usd']);

        // Cambiar precio unitario a $1.50 -> Precio paquete debe ser $36.00 (1.50 * 24)
        $componente->actualizarPrecioUnitarioMayor(0, 1.50);
        $this->assertEquals(1.50, (float) $componente->presentacionesMayor[0]['precio_unitario_usd']);
        $this->assertEquals(36.00, (float) $componente->presentacionesMayor[0]['precio_paquete_usd']);
    }

    /**
     * Test 6: GestionPrecios cuenta con soporte para presentaciones mayoristas
     */
    public function test_gestion_precios_soporta_presentaciones_mayoristas(): void
    {
        $refGP = new ReflectionClass(GestionPrecios::class);

        $this->assertTrue($refGP->hasProperty('presentaciones'));
        $this->assertTrue($refGP->hasMethod('actualizarPrecioPaquetePresentacion'));
        $this->assertTrue($refGP->hasMethod('actualizarPrecioUnitarioPresentacion'));

        $componente = new GestionPrecios();
        $componente->presentaciones = [
            [
                'id' => 1,
                'nombre' => 'Caja x 10',
                'unidades_por_paquete' => 10.0,
                'precio_paquete_usd' => 50.00,
                'precio_unitario_usd' => 5.00,
            ]
        ];

        // Modificar precio del paquete a $60 -> Unitario debe ser $6.00
        $componente->actualizarPrecioPaquetePresentacion(0, 60.00);
        $this->assertEquals(60.00, (float) $componente->presentaciones[0]['precio_paquete_usd']);
        $this->assertEquals(6.00, (float) $componente->presentaciones[0]['precio_unitario_usd']);

        // Modificar precio unitario a $4.00 -> Paquete debe ser $40.00
        $componente->actualizarPrecioUnitarioPresentacion(0, 4.00);
        $this->assertEquals(4.00, (float) $componente->presentaciones[0]['precio_unitario_usd']);
        $this->assertEquals(40.00, (float) $componente->presentaciones[0]['precio_paquete_usd']);
    }

    /**
     * Test 7: ServicioFacturacion y KardexInventarioService integran combos y mayor/detal
     */
    public function test_servicios_facturacion_y_kardex_integracion_combos_y_mayor(): void
    {
        $refKardex = new ReflectionClass(KardexInventarioService::class);
        $this->assertTrue($refKardex->hasMethod('descontarStockVenta'));
        $this->assertTrue($refKardex->hasMethod('reingresarStockDevolucion'));

        $refFacturacion = new ReflectionClass(ServicioFacturacion::class);
        $this->assertTrue($refFacturacion->hasMethod('procesarVenta'));
        $this->assertTrue($refFacturacion->hasMethod('anularFactura'));

        // Verificar código de ServicioImpresionFiscal para líneas mayoristas y combos
        $impresionSource = file_get_contents(app_path('Services/ServicioImpresionFiscal.php'));
        $this->assertStringContainsString('es_venta_mayor', $impresionSource);
        $this->assertStringContainsString('es_combo', $impresionSource);

        // Verificar migración 32
        $migracionPath = database_path('migrations/2026_01_01_000032_crear_combos_y_presentaciones_mayor_detal.php');
        $this->assertFileExists($migracionPath);
        $migracionContent = file_get_contents($migracionPath);
        $this->assertStringContainsString('producto_combo_items', $migracionContent);
        $this->assertStringContainsString('producto_presentaciones', $migracionContent);
        $this->assertStringContainsString('producto_presentacion_id', $migracionContent);
        $this->assertStringContainsString('es_venta_mayor', $migracionContent);
        $this->assertStringContainsString('es_combo', $migracionContent);
    }
}
