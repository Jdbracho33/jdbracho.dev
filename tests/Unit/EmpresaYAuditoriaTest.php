<?php

namespace Tests\Unit;

use App\Models\BitacoraAuditoria;
use App\Models\Empresa;
use PHPUnit\Framework\TestCase;

class EmpresaYAuditoriaTest extends TestCase
{
    /**
     * Verificar que Empresa cuenta con los métodos estáticos obtener() y obtenerDatos().
     */
    public function test_metodos_obtener_empresa_existen(): void
    {
        $reflection = new \ReflectionClass(Empresa::class);

        $this->assertTrue($reflection->hasMethod('obtenerDatos'), 'Empresa debe tener el método estático obtenerDatos()');
        $this->assertTrue($reflection->hasMethod('obtener'), 'Empresa debe tener el método estático obtener()');

        $metodoObtener = $reflection->getMethod('obtener');
        $this->assertTrue($metodoObtener->isStatic(), 'El método obtener() debe ser estático');
    }

    /**
     * Verificar que BitacoraAuditoria cuenta con el método estático registrar().
     */
    public function test_metodo_registrar_bitacora_existe(): void
    {
        $reflection = new \ReflectionClass(BitacoraAuditoria::class);

        $this->assertTrue($reflection->hasMethod('registrar'), 'BitacoraAuditoria debe tener el método estático registrar()');

        $metodoRegistrar = $reflection->getMethod('registrar');
        $this->assertTrue($metodoRegistrar->isStatic(), 'El método registrar() debe ser estático');

        $parametros = array_map(fn($p) => $p->getName(), $metodoRegistrar->getParameters());
        $this->assertContains('modulo', $parametros);
        $this->assertContains('accion', $parametros);
        $this->assertContains('tabla', $parametros);
        $this->assertContains('registroId', $parametros);
        $this->assertContains('descripcion', $parametros);

        // Verificar que registroId y descripcion aceptan tipos flexibles (mixed) para evitar TypeErrors
        $refRegistroId = $metodoRegistrar->getParameters()[3];
        $refDescripcion = $metodoRegistrar->getParameters()[4];
        $this->assertTrue(
            !$refRegistroId->hasType() || $refRegistroId->getType()->getName() === 'mixed',
            'registroId debe aceptar tipos flexibles'
        );
        $this->assertTrue(
            !$refDescripcion->hasType() || $refDescripcion->getType()->getName() === 'mixed',
            'descripcion debe aceptar tipos flexibles'
        );
    }

    /**
     * Verificar que BitacoraAuditoria sanitiza y trunca la columna accion para evitar SQLSTATE[22001].
     */
    public function test_mutador_accion_bitacora_trunca_a_longitud_segura(): void
    {
        $bitacora = new BitacoraAuditoria();
        $bitacora->accion = 'ACTUALIZAR_LICENCIA_DISTRIBUIDOR_EXTRA_LARGA';
        $this->assertLessThanOrEqual(30, mb_strlen($bitacora->accion));
        $this->assertEquals(30, mb_strlen($bitacora->accion));
    }
}
