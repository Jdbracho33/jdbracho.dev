<?php

namespace Tests\Unit;

use App\Models\ArqueoCaja;
use App\Models\Caja;
use App\Models\ConfiguracionSistema;
use App\Models\Empresa;
use App\Models\InventarioDeposito;
use App\Models\TasaCambio;
use App\Models\Vendedor;
use App\Services\ServicioBaseDatos;
use PHPUnit\Framework\TestCase;

class MetodosEstaticosAuditoriaTest extends TestCase
{
    public function test_metodos_estaticos_clave_existen(): void
    {
        $this->assertTrue(method_exists(Empresa::class, 'obtener'));
        $this->assertTrue(method_exists(Empresa::class, 'obtenerDatos'));

        $this->assertTrue(method_exists(ConfiguracionSistema::class, 'obtener'));
        $this->assertTrue(method_exists(Caja::class, 'obtenerCajaPorDefecto'));
        $this->assertTrue(method_exists(Vendedor::class, 'obtenerVendedorPorDefecto'));

        $this->assertTrue(method_exists(TasaCambio::class, 'obtenerTasaOficial'));
        $this->assertTrue(method_exists(TasaCambio::class, 'obtenerTasaPorMonedaId'));

        $this->assertTrue(method_exists(InventarioDeposito::class, 'obtenerOCrear'));
        $this->assertTrue(method_exists(ArqueoCaja::class, 'obtenerArqueoAbierto'));

        $this->assertTrue(method_exists(ServicioBaseDatos::class, 'obtenerTamanoFormateado'));
    }
}
