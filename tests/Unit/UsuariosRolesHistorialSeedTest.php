<?php

namespace Tests\Unit;

use App\Models\ConfiguracionSistema;
use App\Models\Rol;
use App\Models\Usuario;
use Carbon\Carbon;
use Database\Seeders\UsuarioSeeder;
use Tests\TestCase;

class UsuariosRolesHistorialSeedTest extends TestCase
{
    /**
     * Verificar que la estructura de usuarios del seeder define exactamente
     * 5 usuarios por cada rol operativo (Cajero, Almacenista, Contador, Mesonero)
     * y que todos poseen fecha de registro superior a 30 días continuos.
     */
    public function test_estructura_cinco_usuarios_por_rol_con_antiguedad_superior_a_un_mes(): void
    {
        $seederFile = file_get_contents(database_path('seeders/UsuarioSeeder.php'));

        // 1. Roles operativos cubiertos
        $rolesOperativos = ['Cajero', 'Almacenista', 'Contador', 'Mesonero'];
        foreach ($rolesOperativos as $rol) {
            $this->assertStringContainsString("'{$rol}' =>", $seederFile, "El seeder debe contener la definición del rol {$rol}.");
        }

        // 2. Verificar que existen 5 cajeros definidos
        $this->assertStringContainsString('cajero@empresa.com', $seederFile);
        $this->assertStringContainsString('valeria.cajero@empresa.com', $seederFile);
        $this->assertStringContainsString('roberto.cajero@empresa.com', $seederFile);
        $this->assertStringContainsString('daniela.cajero@empresa.com', $seederFile);
        $this->assertStringContainsString('luis.cajero@empresa.com', $seederFile);

        // 3. Verificar que existen 5 almacenistas definidos
        $this->assertStringContainsString('almacen@empresa.com', $seederFile);
        $this->assertStringContainsString('jorge.almacen@empresa.com', $seederFile);
        $this->assertStringContainsString('miguel.almacen@empresa.com', $seederFile);
        $this->assertStringContainsString('ramon.almacen@empresa.com', $seederFile);
        $this->assertStringContainsString('jose.almacen@empresa.com', $seederFile);

        // 4. Verificar que existen 5 contadores definidos
        $this->assertStringContainsString('contador@empresa.com', $seederFile);
        $this->assertStringContainsString('fernando.contador@empresa.com', $seederFile);
        $this->assertStringContainsString('carmen.contador@empresa.com', $seederFile);
        $this->assertStringContainsString('gabriel.contador@empresa.com', $seederFile);
        $this->assertStringContainsString('patricia.contador@empresa.com', $seederFile);

        // 5. Verificar que existen 5 mesoneros definidos
        $this->assertStringContainsString('mesonero@empresa.com', $seederFile);
        $this->assertStringContainsString('jesus.mesonero@empresa.com', $seederFile);
        $this->assertStringContainsString('sofia.mesonero@empresa.com', $seederFile);
        $this->assertStringContainsString('manuel.mesonero@empresa.com', $seederFile);
        $this->assertStringContainsString('andrea.mesonero@empresa.com', $seederFile);

        // 5.1. Personal de Cocina integrado
        $this->assertStringContainsString('cocina@empresa.com', $seederFile);
        $this->assertStringContainsString("'nombre' => 'Cocinero'", $seederFile);

        // 6. Antigüedad: Todas las antigüedades definidas deben superar los 30 días
        preg_match_all("/'antiguedad_dias'\s*=>\s*(\d+)/", $seederFile, $coincidencias);
        $this->assertGreaterThanOrEqual(20, count($coincidencias[1]), 'Debe haber al menos 20 usuarios operativos con antigüedad configurada.');
        foreach ($coincidencias[1] as $dias) {
            $this->assertGreaterThanOrEqual(30, (int) $dias, "La antigüedad de {$dias} días debe ser mayor o igual a 30 días (más de un mes).");
        }

        // 7. Licencia: Debe configurar el plan Corporativo (50 usuarios)
        $this->assertStringContainsString("'limite_usuarios' => 50", $seederFile);
        $this->assertStringContainsString("'plan_licencia' => 'CORPORATIVO'", $seederFile);
    }
}
