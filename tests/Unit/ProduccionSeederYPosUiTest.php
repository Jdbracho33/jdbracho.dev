<?php

namespace Tests\Unit;

use App\Livewire\PuntoVenta;
use App\Models\CorrelativoFiscal;
use App\Models\MetodoPago;
use App\Models\PeriodoFiscal;
use App\Models\UnidadMedida;
use Database\Seeders\ProduccionSeeder;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ProduccionSeederYPosUiTest extends TestCase
{
    /**
     * Test 1: Verificar que ProduccionSeeder usa columnas exactas del esquema real.
     */
    public function test_produccion_seeder_esquema_real_y_cero_columnas_invalidas(): void
    {
        $this->assertTrue(class_exists(ProduccionSeeder::class));

        $seederContent = File::get(database_path('seeders/ProduccionSeeder.php'));

        // Cero 'es_divisa' en metodos_pago
        $this->assertStringNotContainsString("'es_divisa'", $seederContent);

        // metodos_pago usa columnas válidas
        $this->assertStringContainsString("'cuenta_contable_codigo'", $seederContent);
        $this->assertStringContainsString("'permite_cambio'", $seederContent);
        $this->assertStringContainsString("'requiere_referencia'", $seederContent);

        // unidades_medida usa abreviatura (no codigo ni es_fraccionable)
        $this->assertStringNotContainsString("'es_fraccionable'", $seederContent);
        $this->assertStringContainsString("'abreviatura'", $seederContent);
        $this->assertStringContainsString("'factor_conversion_base'", $seederContent);

        // periodos_fiscales usa anio, mes, estado (no fecha_inicio ni cerrado_en)
        $this->assertStringNotContainsString("'fecha_inicio'", $seederContent);
        $this->assertStringNotContainsString("'cerrado_en'", $seederContent);
        $this->assertStringContainsString("'anio'", $seederContent);
        $this->assertStringContainsString("'mes'", $seederContent);

        // correlativos_fiscales usa serie y ultimo_numero_control (no prefijo ni numero_control_actual)
        $this->assertStringNotContainsString("'numero_control_actual'", $seederContent);
        $this->assertStringContainsString("'serie'", $seederContent);
        $this->assertStringContainsString("'ultimo_numero_control'", $seederContent);
    }

    /**
     * Test 2: Verificar métodos de Lotes FEFO, Seriales y Vaciado en PuntoVenta.
     */
    public function test_punto_venta_metodos_lotes_seriales_y_vaciado(): void
    {
        $pos = new PuntoVenta();

        $this->assertTrue(method_exists($pos, 'obtenerLoteSugeridoFEFO'));
        $this->assertTrue(method_exists($pos, 'obtenerLotesProducto'));
        $this->assertTrue(method_exists($pos, 'obtenerSerialesProducto'));
        $this->assertTrue(method_exists($pos, 'asignarLoteItem'));
        $this->assertTrue(method_exists($pos, 'asignarSerialItem'));
        $this->assertTrue(method_exists($pos, 'solicitarVaciarCarrito'));
        $this->assertTrue(method_exists($pos, 'vaciarCarrito'));

        // Simular carrito con asignación reactiva
        $pos->carrito = [
            0 => [
                'producto_id' => 1,
                'nombre' => 'Producto Prueba',
                'cantidad' => 2,
                'precio_unitario_base' => 100,
                'subtotal' => 200,
                'monto_iva' => 32,
                'total' => 232,
                'numero_lote' => null,
                'serial_imei' => null,
            ],
        ];

        $pos->asignarLoteItem(0, 'LOTE-TEST-2026');
        $this->assertSame('LOTE-TEST-2026', $pos->carrito[0]['numero_lote']);

        $pos->asignarSerialItem(0, 'SN-9988776655');
        $this->assertSame('SN-9988776655', $pos->carrito[0]['serial_imei']);
    }

    /**
     * Test 3: Verificar que punto-venta.blade.php tiene los selectores y enlaces UI.
     */
    public function test_punto_venta_vista_ui_lotes_seriales_y_vaciado(): void
    {
        $vistaPath = resource_path('views/livewire/punto-venta.blade.php');
        $this->assertTrue(File::exists($vistaPath));

        $contenido = File::get($vistaPath);

        // Selector/input de lote FEFO conectado
        $this->assertStringContainsString('asignarLoteItem', $contenido);
        $this->assertStringContainsString('Lote FEFO:', $contenido);

        // Selector/input de serial/IMEI conectado
        $this->assertStringContainsString('asignarSerialItem', $contenido);
        $this->assertStringContainsString('Serial', $contenido);

        // Botón de vaciar carrito conectado a solicitarVaciarCarrito
        $this->assertStringContainsString('solicitarVaciarCarrito', $contenido);
    }

    /**
     * Test 4: Verificar corrección CSS en gestion-empresa.blade.php.
     */
    public function test_gestion_empresa_typo_css_corregido(): void
    {
        $vistaPath = resource_path('views/livewire/admin/gestion-empresa.blade.php');
        $this->assertTrue(File::exists($vistaPath));

        $contenido = File::get($vistaPath);

        // Cero px-3py-2
        $this->assertStringNotContainsString('px-3py-2', $contenido);

        // Espaciado correcto px-3 py-2
        $this->assertStringContainsString('px-3 py-2', $contenido);
    }
}
