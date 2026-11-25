<?php

namespace Tests\Unit;

use App\Livewire\PuntoVenta;
use App\Services\CalculadoraBimonedaService;
use App\Services\ServicioFacturacion;
use ReflectionClass;
use Tests\TestCase;

class ToleranciaRedondeoFacturacionTest extends TestCase
{
    public function test_servicio_facturacion_posee_metodo_crear_factura_alias(): void
    {
        $ref = new ReflectionClass(ServicioFacturacion::class);
        $this->assertTrue($ref->hasMethod('crearFactura'), 'ServicioFacturacion debe tener alias crearFactura');
        $this->assertTrue($ref->hasMethod('procesarVenta'), 'ServicioFacturacion debe tener metodo procesarVenta');
    }

    public function test_punto_venta_codigo_calibra_con_gran_total_base(): void
    {
        $archivo = file_get_contents(app_path('Livewire/PuntoVenta.php'));

        // Verificar que PuntoVenta no descuente el IGTF al calcular el exceso
        $this->assertStringContainsString('gran_total_base', $archivo);
        $this->assertStringContainsString('totalObjetivoConIgtf', $archivo);
        $this->assertStringNotContainsString('$exceso = round($this->totalPagadoBase - $this->totales[\'total_base\'], 2);', $archivo);
    }

    public function test_servicio_facturacion_maneja_tolerancia_centavos(): void
    {
        $archivo = file_get_contents(app_path('Services/ServicioFacturacion.php'));

        $this->assertStringContainsString('diferenciaCentavos', $archivo);
        $this->assertStringContainsString('0.10', $archivo);
    }

    public function test_contabilidad_automatica_equilibra_asiento_venta(): void
    {
        $archivo = file_get_contents(app_path('Services/ContabilidadAutomaticaService.php'));

        $this->assertStringContainsString('$montoVentaNeta = round($totalDebe - $totalHaber, 2);', $archivo);
        $this->assertStringContainsString('$this->validarPartidaDoble($totalDebe, $totalHaber);', $archivo);
    }

    public function test_servicio_facturacion_auditoria_registro_id_y_descripcion(): void
    {
        $archivo = file_get_contents(app_path('Services/ServicioFacturacion.php'));

        $this->assertStringContainsString("BitacoraAuditoria::registrar(", $archivo);
        $this->assertStringContainsString("registroId: \$factura->id", $archivo);
        $this->assertStringContainsString("descripcion: \"Emisión de Factura N°", $archivo);
    }

    public function test_punto_venta_provee_empresa_datos_y_vista_es_defensiva(): void
    {
        $archivoPhp = file_get_contents(app_path('Livewire/PuntoVenta.php'));
        $archivoBlade = file_get_contents(resource_path('views/livewire/punto-venta.blade.php'));

        $this->assertStringContainsString("'empresaDatos' => \$this->empresa", $archivoPhp);
        $this->assertStringContainsString("\$empresaDatos = \$empresaDatos ?? \$this->empresa ?? \App\Models\Empresa::obtenerDatos();", $archivoBlade);
    }

    public function test_punto_venta_conteo_fisico_tolera_vacio_y_getter_defensivo(): void
    {
        $pv = new PuntoVenta();
        $pv->conteoFisicoEfectivoBs = "";
        $this->assertEquals("", $pv->conteoFisicoEfectivoBs);

        $pv->conteoFisicoEfectivoBs = null;
        $this->assertNull($pv->conteoFisicoEfectivoBs);

        // Si la propiedad es desreferenciada (unset), el getter defensivo no lanza PropertyNotFoundException
        unset($pv->conteoFisicoEfectivoBs);
        $this->assertEquals(0.00, $pv->conteoFisicoEfectivoBs);
    }
}
