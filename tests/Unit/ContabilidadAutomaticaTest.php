<?php

namespace Tests\Unit;

use App\Services\ContabilidadAutomaticaService;
use Exception;
use PHPUnit\Framework\TestCase;

class ContabilidadAutomaticaTest extends TestCase
{
    protected ContabilidadAutomaticaService $contabilidad;

    protected function setUp(): void
    {
        parent::setUp();
        $this->contabilidad = new ContabilidadAutomaticaService();
    }

    /**
     * Prueba de validación estricta de partida doble cuando Debe = Haber.
     */
    public function test_partida_doble_valida_cuando_cuadra_exacto(): void
    {
        $debe = 1540.50;
        $haber = 1540.50;

        $this->expectNotToPerformAssertions();
        $this->contabilidad->validarPartidaDoble($debe, $haber);
    }

    /**
     * Prueba de rechazo estricto cuando existe descuadre de céntimos (cero tolerancia).
     */
    public function test_partida_doble_lanza_excepcion_en_descuadre(): void
    {
        $debe = 1540.50;
        $haber = 1540.48; // Descuadre de 0.02 Bs.

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Error de Integridad Contable (VEN-NIF): El asiento está descuadrado.');

        $this->contabilidad->validarPartidaDoble($debe, $haber);
    }
}
