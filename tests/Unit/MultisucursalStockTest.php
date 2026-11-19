<?php

namespace Tests\Unit;

use App\Models\Deposito;
use App\Models\InventarioDeposito;
use App\Models\Producto;
use Tests\TestCase;

class MultisucursalStockTest extends TestCase
{
    /**
     * Verificar que el modelo Deposito maneja correctamente sucursales y sus métodos de consulta.
     */
    public function test_deposito_metodos_sucursales(): void
    {
        $depPrincipal = new Deposito();
        $depPrincipal->setRawAttributes([
            'id' => 1,
            'codigo' => 'DEP-01',
            'nombre' => 'Tienda Principal Caracas',
            'ubicacion' => 'Av. Francisco de Miranda',
            'telefono' => '0212-1234567',
            'ciudad' => 'Caracas',
            'es_principal' => true,
            'activo' => true,
        ]);

        $this->assertTrue($depPrincipal->es_principal);
        $this->assertStringContainsString('Tienda Principal', $depPrincipal->nombre_completo);
        $this->assertStringContainsString('Caracas', $depPrincipal->direccion_formateada);

        $depSucursal = new Deposito();
        $depSucursal->setRawAttributes([
            'id' => 2,
            'codigo' => 'DEP-02',
            'nombre' => 'Sucursal Valencia',
            'ubicacion' => 'C.C. Sambil',
            'telefono' => '0241-7654321',
            'ciudad' => 'Valencia',
            'es_principal' => false,
            'activo' => true,
        ]);

        $this->assertFalse($depSucursal->es_principal);
        $this->assertStringContainsString('Sucursal Externa', $depSucursal->nombre_completo);
    }

    /**
     * Verificar que el modelo Producto calcula el stock en cada sucursal y en sucursales externas.
     */
    public function test_producto_stock_en_sucursales_y_externas(): void
    {
        $producto = new Producto();
        $producto->setRawAttributes([
            'id' => 10,
            'codigo_interno' => 'ART-100',
            'nombre' => 'Harina PAN 1Kg',
            'stock_minimo' => 5,
            'precio_venta_base' => 1.20,
        ]);

        $inv1 = new InventarioDeposito();
        $inv1->setRawAttributes([
            'producto_id' => 10,
            'deposito_id' => 1,
            'cantidad_disponible' => 25.0,
            'cantidad_reservada' => 0.0,
        ]);

        $inv2 = new InventarioDeposito();
        $inv2->setRawAttributes([
            'producto_id' => 10,
            'deposito_id' => 2,
            'cantidad_disponible' => 50.0,
            'cantidad_reservada' => 5.0,
        ]);

        $producto->setRelation('existencias', collect([$inv1, $inv2]));

        // Stock en tienda 1 (local)
        $this->assertEquals(25.0, $producto->stockEnDeposito(1));

        // Stock en tienda 2 (externa)
        $this->assertEquals(50.0, $producto->stockEnDeposito(2));

        // Stock en tienda inexistente
        $this->assertEquals(0.0, $producto->stockEnDeposito(99));
    }
}
