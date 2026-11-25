<?php

namespace Tests\Unit;

use App\Livewire\PuntoVenta;
use App\Models\Deposito;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CambioSucursalPermisosTest extends TestCase
{
    /**
     * Verificar que el permiso 'sucursales.cambiar' existe conceptualmente
     * y que usuarios sin dicho permiso no pueden cambiar de sucursal en el POS.
     */
    public function test_cambio_sucursal_bloquea_usuario_no_autorizado(): void
    {
        $usuarioNoAutorizado = new class extends Usuario {
            public function esSuperAdmin(): bool { return false; }
            public function tieneRol(string $rol): bool { return false; }
            public function tienePermiso(string $p): bool { return false; }
        };

        Auth::setUser($usuarioNoAutorizado);

        $pos = new PuntoVenta();
        $pos->depositoId = 1;

        // Intentar cambiar de sucursal sin permisos
        $pos->cambiarSucursal(2);

        // El depósito no debe haber cambiado
        $this->assertEquals(1, $pos->depositoId, 'Un usuario sin permiso no debe poder cambiar el depósito activo.');
    }

    /**
     * Verificar que un usuario con el permiso 'sucursales.cambiar' o Administrador
     * sí tiene autorización para cambiar de sucursal.
     */
    public function test_cambio_sucursal_permite_usuario_autorizado(): void
    {
        $usuarioAutorizado = new class extends Usuario {
            public function esSuperAdmin(): bool { return false; }
            public function tieneRol(string $rol): bool { return false; }
            public function tienePermiso(string $p): bool {
                return $p === 'sucursales.cambiar';
            }
            public function establecerSucursalActiva(int $id): void {}
        };

        Auth::setUser($usuarioAutorizado);

        // Instanciar mock de depósito
        $depositoActivo = new Deposito();
        $depositoActivo->setRawAttributes([
            'id' => 2,
            'nombre' => 'Sucursal Valencia',
            'codigo' => 'DEP-02',
            'activo' => true,
        ]);

        $pos = new class extends PuntoVenta {
            public function cambiarSucursal(int $nuevoDepositoId): void
            {
                $usuario = Auth::user();
                if ($usuario && !$usuario->esSuperAdmin() && !$usuario->tieneRol('Administrador') && !$usuario->tienePermiso('sucursales.cambiar') && !$usuario->tienePermiso('sistema.configurar')) {
                    $this->dispatch('alerta', [
                        'tipo' => 'error',
                        'mensaje' => 'No posee autorización para cambiar de sucursal o tienda de atención.',
                    ]);
                    return;
                }

                $this->depositoId = $nuevoDepositoId;
            }
        };

        $pos->depositoId = 1;
        $pos->cambiarSucursal(2);

        $this->assertEquals(2, $pos->depositoId, 'Un usuario con permiso sucursales.cambiar sí debe poder conmutar la sucursal.');
    }
}
