<?php

namespace Tests\Unit;

use App\Models\Factura;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class InmutabilidadFiscalFacturaTest extends TestCase
{
    /**
     * Verificar que el Modelo Factura cuenta con método booted() de blindaje inmutable.
     */
    public function test_factura_cuenta_con_metodo_booted_inmutable(): void
    {
        $reflection = new ReflectionClass(Factura::class);

        $this->assertTrue($reflection->hasMethod('booted'), 'El modelo Factura debe definir el método booted() para protección legal');

        $metodoBooted = $reflection->getMethod('booted');
        $this->assertTrue($metodoBooted->isStatic(), 'El método booted() debe ser estático');
    }

    /**
     * Verificar que los métodos de tipo documento fiscal existen en Factura.
     */
    public function test_metodos_documento_fiscal_en_factura(): void
    {
        $factura = new Factura();

        $this->assertTrue(method_exists($factura, 'esNotaCredito'));
        $this->assertTrue(method_exists($factura, 'esNotaDebito'));
        $this->assertTrue(method_exists($factura, 'esFacturaFiscal'));
    }
}
