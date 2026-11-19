<?php

namespace Tests\Unit;

use App\Livewire\PuntoVenta;
use Livewire\Attributes\Locked;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class LivewireSeguridadYLockedPuntoVentaTest extends TestCase
{
    /**
     * Verificar que todas las propiedades sensibles de PuntoVenta están blindadas con #[Locked]
     * para impedir su alteración fraudulenta desde la consola del navegador.
     */
    public function test_propiedades_sensibles_tienen_atributo_locked(): void
    {
        $reflection = new ReflectionClass(PuntoVenta::class);

        $propiedadesObligatoriasLocked = [
            'depositoId',
            'clienteId',
            'tasaCambio',
            'vendedorId',
            'cajaId',
            'facturaRecienteId',
            'facturaRecienteNumero',
            'arqueoSeleccionadoId',
            'productoConsultadoId',
            'idempotenciaToken',
        ];

        foreach ($propiedadesObligatoriasLocked as $propNombre) {
            $this->assertTrue($reflection->hasProperty($propNombre), "La propiedad {$propNombre} debe existir en PuntoVenta");

            $prop = $reflection->getProperty($propNombre);
            $atributosLocked = $prop->getAttributes(Locked::class);

            $this->assertNotEmpty(
                $atributosLocked,
                "La propiedad {$propNombre} DEBE tener el atributo #[Locked] para evitar vulnerabilidades IDOR y anti-fraude en Livewire 3"
            );
        }
    }

    /**
     * Verificar que el archivo PuntoVenta contiene los 'use' requeridos para modelos como Categoria.
     */
    public function test_punto_venta_importa_categoria_y_modelos(): void
    {
        $archivo = file_get_contents(__DIR__ . '/../../app/Livewire/PuntoVenta.php');
        $this->assertStringContainsString('use App\Models\Categoria;', $archivo);
        $this->assertStringContainsString('use App\Models\MovimientoCaja;', $archivo);
        $this->assertStringContainsString('use App\Models\TicketEnEspera;', $archivo);
        $this->assertStringContainsString('use Illuminate\Support\Facades\Schema;', $archivo);
    }
}
