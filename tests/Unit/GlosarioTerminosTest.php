<?php

namespace Tests\Unit;

use App\Support\GlosarioTerminos;
use PHPUnit\Framework\TestCase;

class GlosarioTerminosTest extends TestCase
{
    public function test_glosario_contiene_terminos_completos(): void
    {
        $terminos = GlosarioTerminos::todos();
        $this->assertNotEmpty($terminos, 'El glosario de términos no puede estar vacío');

        $clavesEsperadas = ['clave', 'modulo', 'modulo_nombre', 'titulo', 'badge', 'color', 'que_es', 'como_funciona', 'base_legal_o_tip'];

        foreach ($terminos as $t) {
            foreach ($clavesEsperadas as $clave) {
                $this->assertArrayHasKey($clave, $t, "El término {$t['clave']} debe contener la clave {$clave}");
                $this->assertNotEmpty($t[$clave], "El campo {$clave} en el término {$t['clave']} no debe estar vacío");
            }
        }
    }

    public function test_modulos_glosario_cubren_todos_los_modulos_principales(): void
    {
        $modulos = GlosarioTerminos::modulos();

        $modulosRequeridos = [
            'inventario', 'productos', 'pos', 'facturas', 'fiscal',
            'monedas', 'precios', 'contabilidad', 'nomina', 'cajas',
            'empresa', 'usuarios', 'categorias', 'dashboard', 'carpetas', 'superadmin'
        ];

        foreach ($modulosRequeridos as $m) {
            $this->assertArrayHasKey($m, $modulos, "El módulo {$m} debe existir en el catálogo del glosario");
            $terminosModulo = GlosarioTerminos::obtenerPorModulo($m);
            $this->assertNotEmpty($terminosModulo, "Debe haber términos definidos para el módulo {$m}");
        }
    }
}
