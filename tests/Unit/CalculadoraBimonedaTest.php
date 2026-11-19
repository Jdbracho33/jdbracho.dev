<?php

namespace Tests\Unit;

use App\Services\CalculadoraBimonedaService;
use PHPUnit\Framework\TestCase;

class CalculadoraBimonedaTest extends TestCase
{
    protected CalculadoraBimonedaService $calculadora;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculadora = new CalculadoraBimonedaService();
    }

    /**
     * Prueba de conversión exacta de Divisa a Moneda Base y viceversa.
     */
    public function test_conversion_exacta_bimoneda(): void
    {
        $tasa = 50.0000;
        $montoUsd = 12.50;

        $montoVes = $this->calculadora->convertirRefABase($montoUsd, $tasa, 4);
        $this->assertEquals(625.0000, $montoVes);

        $montoUsdReverso = $this->calculadora->convertirBaseARef($montoVes, $tasa, 2);
        $this->assertEquals(12.50, $montoUsdReverso);
    }

    /**
     * Prueba de cálculo de línea con alícuota general (16%).
     */
    public function test_calculo_linea_iva_general(): void
    {
        $tasa = 45.0000;
        $cantidad = 2.0;
        $precioUnitarioRef = 10.00; // $10 cada uno = $20 total

        $linea = $this->calculadora->calcularLinea($cantidad, $precioUnitarioRef, $tasa, 16.00, false);

        $this->assertEquals(450.00, $linea['precio_unitario_base']);
        $this->assertEquals(900.00, $linea['subtotal_base']);
        $this->assertEquals(20.00, $linea['subtotal_ref']);
        $this->assertEquals(144.00, $linea['monto_iva_base']); // 16% de 900
        $this->assertEquals(1044.00, $linea['total_base']);
        $this->assertEquals(23.20, $linea['total_ref']);
    }

    /**
     * Prueba de cálculo de línea con alícuota reducida (8%) y exenta (0%).
     */
    public function test_calculo_linea_iva_reducido_y_exento(): void
    {
        $tasa = 50.0000;

        // Reducido 8%
        $lineaReducida = $this->calculadora->calcularLinea(1, 100.00, $tasa, 8.00);
        $this->assertEquals(5000.00, $lineaReducida['subtotal_base']);
        $this->assertEquals(400.00, $lineaReducida['monto_iva_base']); // 8% de 5000
        $this->assertEquals(5400.00, $lineaReducida['total_base']);

        // Exento 0%
        $lineaExenta = $this->calculadora->calcularLinea(1, 100.00, $tasa, 0.00);
        $this->assertEquals(5000.00, $lineaExenta['subtotal_base']);
        $this->assertEquals(0.00, $lineaExenta['monto_iva_base']);
        $this->assertEquals(5000.00, $lineaExenta['total_base']);
    }

    /**
     * Prueba de cálculo de alícuota suntuaria (+15% sobrealícuota).
     */
    public function test_calculo_linea_suntuaria(): void
    {
        $tasa = 50.0000;
        $lineaSuntuaria = $this->calculadora->calcularLinea(1, 100.00, $tasa, 16.00, true);

        $this->assertEquals(5000.00, $lineaSuntuaria['subtotal_base']);
        $this->assertEquals(800.00, $lineaSuntuaria['monto_iva_base']);      // 16% = 800 Bs
        $this->assertEquals(750.00, $lineaSuntuaria['monto_suntuario_base']); // 15% = 750 Bs
        $this->assertEquals(6550.00, $lineaSuntuaria['total_base']);        // 5000 + 800 + 750 = 6550 Bs
    }

    /**
     * Prueba de IGTF quirúrgico (3% sobre divisas en efectivo/Zelle y 0% en Bolívares).
     */
    public function test_igtf_quirurgico_estricto(): void
    {
        $tasa = 50.0000;

        $pagosMixtos = [
            [
                'metodo_codigo' => 'EFECTIVO_DIVISA',
                'monto_en_moneda' => 50.00, // $50 = 2,500 Bs.
                'monto_equivalente_base' => 2500.00,
                'es_divisa' => true,
            ],
            [
                'metodo_codigo' => 'PAGO_MOVIL',
                'monto_en_moneda' => 1000.00,
                'monto_equivalente_base' => 1000.00,
                'es_divisa' => false,
            ],
            [
                'metodo_codigo' => 'PUNTO_VENTA',
                'monto_en_moneda' => 500.00,
                'monto_equivalente_base' => 500.00,
                'es_divisa' => false,
            ],
        ];

        $resultado = $this->calculadora->calcularIgtfQuirurgico($pagosMixtos, $tasa, true);

        $this->assertTrue($resultado['aplica_igtf']);
        $this->assertEquals(3.00, $resultado['porcentaje']);
        $this->assertEquals(50.00, $resultado['base_divisas_usd']);
        $this->assertEquals(2500.00, $resultado['base_divisas_ves']);
        $this->assertEquals(75.00, $resultado['monto_igtf_ves']); // 3% de 2,500 Bs = 75 Bs
        $this->assertEquals(1.50, $resultado['monto_igtf_usd']);  // 3% de $50 = $1.50
    }

    /**
     * Prueba de vuelto cruzado híbrido (vuelto parte en USD y parte en Bolívares).
     */
    public function test_vuelto_cruzado_hibrido(): void
    {
        $tasa = 50.0000;
        $totalPagar = 2000.00;  // Factura de 2,000 Bs ($40)
        $totalPagado = 3000.00; // Cliente pagó 3,000 Bs ($60) -> Cambio total: 1,000 Bs ($20)

        // El cajero entrega $10 en billete y el resto en Bolívares
        $vueltoDeseadoUsd = 10.00;

        $vuelto = $this->calculadora->calcularVueltoCruzado($totalPagar, $totalPagado, $tasa, $vueltoDeseadoUsd);

        $this->assertEquals(1000.00, $vuelto['cambio_total_base']);
        $this->assertEquals(20.00, $vuelto['cambio_total_ref']);
        $this->assertEquals(10.00, $vuelto['vuelto_entregado_usd']);
        $this->assertEquals(500.00, $vuelto['vuelto_entregado_usd_en_bs']);
        $this->assertEquals(500.00, $vuelto['vuelto_restante_bs']);
    }
}
