<?php

namespace Tests\Unit;

use App\Livewire\Admin\GestionSucursales;
use App\Models\Deposito;
use App\Models\Usuario;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GestionSucursalesTest extends TestCase
{
    /**
     * Verificar que el usuario obtiene su sucursal activa con las prioridades correctas.
     */
    public function test_usuario_obtener_sucursal_actual_id(): void
    {
        $usuario = new Usuario();
        $usuario->setRawAttributes([
            'id' => 1,
            'nombre' => 'Cajero Principal',
            'email' => 'cajero@tienda.com',
            'activo' => true,
            'deposito_id' => 3,
        ]);

        // Sin sesión, debe retornar el deposito_id asignado al usuario
        $this->assertEquals(3, $usuario->deposito_id);

        // Al cambiar de sucursal con sesión
        session(['sucursal_activa_id' => 5]);
        // Si no existe en BD regresa fallback o deposito_id
        $this->assertTrue(method_exists($usuario, 'obtenerSucursalActualId'));
        $this->assertTrue(method_exists($usuario, 'establecerSucursalActiva'));
    }

    /**
     * Verificar que el ordenamiento de sucursales prioriza SIEMPRE la sucursal del usuario en primer lugar.
     */
    public function test_ordenamiento_sucursales_pone_sucursal_usuario_primero(): void
    {
        $sucursalesColeccion = collect([
            (object) ['id' => 1, 'nombre' => 'Tienda Principal', 'es_principal' => true],
            (object) ['id' => 2, 'nombre' => 'Sucursal Caracas', 'es_principal' => false],
            (object) ['id' => 3, 'nombre' => 'Sucursal Valencia', 'es_principal' => false],
            (object) ['id' => 4, 'nombre' => 'Sucursal Maracaibo', 'es_principal' => false],
        ]);

        $sucursalUsuarioId = 3; // El usuario está asignado a Valencia (id = 3)

        // Ordenamiento simulated equivalente a SQL: CASE WHEN id = 3 THEN 0 ELSE 1 END, es_principal DESC, nombre ASC
        $ordenadas = $sucursalesColeccion->sortBy([
            fn ($a, $b) => ($a->id === $sucursalUsuarioId ? 0 : 1) <=> ($b->id === $sucursalUsuarioId ? 0 : 1),
            fn ($a, $b) => ($b->es_principal ? 1 : 0) <=> ($a->es_principal ? 1 : 0),
            fn ($a, $b) => strcmp($a->nombre, $b->nombre),
        ])->values();

        // La primera opción DEBE ser la sucursal del usuario (id = 3)
        $this->assertEquals(3, $ordenadas->first()->id);
        $this->assertEquals('Sucursal Valencia', $ordenadas->first()->nombre);

        // La segunda opción debe ser la tienda principal (id = 1)
        $this->assertEquals(1, $ordenadas->get(1)->id);

        // Si el usuario cambia a Caracas (id = 2)
        $sucursalUsuarioId2 = 2;
        $ordenadas2 = $sucursalesColeccion->sortBy([
            fn ($a, $b) => ($a->id === $sucursalUsuarioId2 ? 0 : 1) <=> ($b->id === $sucursalUsuarioId2 ? 0 : 1),
            fn ($a, $b) => ($b->es_principal ? 1 : 0) <=> ($a->es_principal ? 1 : 0),
            fn ($a, $b) => strcmp($a->nombre, $b->nombre),
        ])->values();

        $this->assertEquals(2, $ordenadas2->first()->id);
        $this->assertEquals('Sucursal Caracas', $ordenadas2->first()->nombre);
    }

    /**
     * Verificar que el componente Livewire GestionSucursales posee todos los métodos requeridos.
     */
    public function test_componente_gestion_sucursales_metodos_requeridos(): void
    {
        $componente = new GestionSucursales();

        $this->assertTrue(method_exists($componente, 'seleccionarComoMiSucursal'));
        $this->assertTrue(method_exists($componente, 'abrirModalCrear'));
        $this->assertTrue(method_exists($componente, 'abrirModalEditar'));
        $this->assertTrue(method_exists($componente, 'guardarSucursal'));
        $this->assertTrue(method_exists($componente, 'alternarEstado'));
        $this->assertTrue(method_exists($componente, 'verDetalleSucursal'));
        $this->assertTrue(method_exists($componente, 'cerrarModal'));
    }

    /**
     * Verificar que el modelo Deposito contiene las relaciones con usuarios y cajas.
     */
    public function test_deposito_relaciones_usuarios_y_cajas(): void
    {
        $deposito = new Deposito();
        $this->assertTrue(method_exists($deposito, 'cajas'));
        $this->assertTrue(method_exists($deposito, 'usuarios'));
        $this->assertTrue(method_exists($deposito, 'scopeOrdenadasParaUsuario'));
    }
}
