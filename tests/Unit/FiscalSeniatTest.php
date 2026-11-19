<?php

namespace Tests\Unit;

use App\Services\ServicioFiscalSeniat;
use PHPUnit\Framework\TestCase;

class FiscalSeniatTest extends TestCase
{
    /**
     * Prueba de cálculo quirúrgico de IGTF (3%) únicamente sobre porciones en divisas.
     */
    public function test_calculo_quirurgico_igtf_3_porciento(): void
    {
        $servicioFiscal = new ServicioFiscalSeniat();
        $tasaBcv = 50.00; // 50 Bs. por 1 USD

        // Caso 1: Pago mixto con 20 USD en efectivo y 500 Bs. en Pago Móvil
        // Solo los 20 USD (1,000 Bs.) deben generar 3% de IGTF (30 Bs. / 0.60 $)
        // Los 500 Bs. en Pago Móvil están expresamente exonerados de IGTF.
        $pagos = [
            [
                'metodo_codigo' => 'EFECTIVO_DIVISA',
                'monto_en_moneda' => 20.00,
                'monto_equivalente_base' => 1000.00,
                'es_divisa' => true,
            ],
            [
                'metodo_codigo' => 'PAGO_MOVIL',
                'monto_en_moneda' => 500.00,
                'monto_equivalente_base' => 500.00,
                'es_divisa' => false,
            ],
        ];

        $resultado = $servicioFiscal->calcularIgtfQuirurgico($pagos, $tasaBcv, true);

        $this->assertTrue($resultado['aplica_igtf']);
        $this->assertEquals(3.00, $resultado['porcentaje']);
        $this->assertEquals(20.00, $resultado['base_divisas_usd']);
        $this->assertEquals(1000.00, $resultado['base_divisas_ves']);
        $this->assertEquals(30.00, $resultado['monto_igtf_ves']);
        $this->assertEquals(0.60, $resultado['monto_igtf_usd']);
    }

    /**
     * Prueba de exoneración de IGTF cuando todo el pago es en Bolívares.
     */
    public function test_igtf_cero_cuando_se_paga_100_porciento_en_bolivares(): void
    {
        $servicioFiscal = new ServicioFiscalSeniat();
        $tasaBcv = 50.00;

        $pagos = [
            [
                'metodo_codigo' => 'PUNTO_VENTA',
                'monto_en_moneda' => 2500.00,
                'monto_equivalente_base' => 2500.00,
                'es_divisa' => false,
            ],
            [
                'metodo_codigo' => 'PAGO_MOVIL',
                'monto_en_moneda' => 1200.00,
                'monto_equivalente_base' => 1200.00,
                'es_divisa' => false,
            ],
        ];

        $resultado = $servicioFiscal->calcularIgtfQuirurgico($pagos, $tasaBcv, true);

        $this->assertFalse($resultado['aplica_igtf']);
        $this->assertEquals(0.00, $resultado['base_divisas_ves']);
        $this->assertEquals(0.00, $resultado['monto_igtf_ves']);
    }
}
