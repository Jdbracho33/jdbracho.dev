<?php

namespace Tests\Unit;

use App\Livewire\Admin\GestionMonedas;
use App\Services\ServicioTasaCambioApi;
use Illuminate\Support\Facades\Http;
use ReflectionClass;
use Tests\TestCase;

class GestionMonedasDirectorioApisTest extends TestCase
{
    public function test_directorio_apis_venezuela_retorna_catalogo_completo(): void
    {
        $directorio = ServicioTasaCambioApi::obtenerDirectorioApisVenezuela();

        $this->assertIsArray($directorio);
        $this->assertNotEmpty($directorio);
        $this->assertGreaterThanOrEqual(8, count($directorio));

        foreach ($directorio as $item) {
            $this->assertArrayHasKey('id', $item);
            $this->assertArrayHasKey('nombre', $item);
            $this->assertArrayHasKey('moneda', $item);
            $this->assertArrayHasKey('tipo', $item);
            $this->assertArrayHasKey('url_endpoint', $item);
            $this->assertArrayHasKey('url_web', $item);
            $this->assertArrayHasKey('descripcion', $item);
            $this->assertStringStartsWith('http', $item['url_endpoint']);
            $this->assertStringStartsWith('http', $item['url_web']);
        }

        // Verificar presencia de endpoints clave de Venezuela
        $monedasEnCatalogo = array_column($directorio, 'moneda');
        $this->assertContains('USD', $monedasEnCatalogo);
        $this->assertContains('EUR', $monedasEnCatalogo);
        $this->assertContains('COP', $monedasEnCatalogo);
    }

    public function test_consultar_tasa_por_url_extrae_monto_json(): void
    {
        // Mock de respuesta HTTP de API en formato DolarApi
        Http::fake([
            'https://api.mock.test/dolar' => Http::response([
                'promedio' => 45.8500,
                'fuente' => 'Oficial BCV Test',
                'fechaActualizacion' => '2026-11-21T18:00:00Z',
            ], 200),
        ]);

        $resultado = ServicioTasaCambioApi::consultarTasaPorUrl('https://api.mock.test/dolar', 'USD');

        $this->assertTrue($resultado['exito']);
        $this->assertEquals(45.85, $resultado['tasa']);
        $this->assertEquals('Oficial BCV Test', $resultado['fuente']);
        $this->assertEquals('2026-11-21', $resultado['fecha']);
    }

    public function test_componente_gestion_monedas_posee_metodos_y_propiedades_directorio_api(): void
    {
        $ref = new ReflectionClass(GestionMonedas::class);

        // Propiedades requeridas
        $this->assertTrue($ref->hasProperty('codigoMonedaSeleccionada'));
        $this->assertTrue($ref->hasProperty('urlApiTasa'));
        $this->assertTrue($ref->hasProperty('modoTasa'));
        $this->assertTrue($ref->hasProperty('mostrarModalDirectorioApis'));
        $this->assertTrue($ref->hasProperty('busquedaApi'));
        $this->assertTrue($ref->hasProperty('filtroMonedaApi'));

        // Métodos requeridos
        $this->assertTrue($ref->hasMethod('seleccionarMonedaGestion'));
        $this->assertTrue($ref->hasMethod('consultarLinkApi'));
        $this->assertTrue($ref->hasMethod('sincronizarMontoDesdeLinkApi'));
        $this->assertTrue($ref->hasMethod('abrirDirectorioApis'));
        $this->assertTrue($ref->hasMethod('cerrarDirectorioApis'));
        $this->assertTrue($ref->hasMethod('seleccionarApiDelDirectorio'));
        $this->assertTrue($ref->hasMethod('actualizarTasa'));
    }
}
