<?php

namespace Database\Seeders;

use App\Models\Mesa;
use App\Models\ZonaSalon;
use Illuminate\Database\Seeder;

class RestauranteSeeder extends Seeder
{
    public function run(): void
    {
        // Activar modo híbrido (Comercio + Restaurante) en la configuración del sistema
        try {
            $config = \App\Models\ConfiguracionSistema::obtener();
            $config->update(['modo_operacion' => \App\Models\ConfiguracionSistema::MODO_HIBRIDO]);
        } catch (\Throwable $e) {}

        // 1. Zona: Salón Principal
        $salon = ZonaSalon::firstOrCreate(
            ['nombre' => 'Salón Principal'],
            ['orden' => 1, 'activo' => true]
        );

        $mesasSalon = [
            ['codigo_nombre' => 'Mesa 01', 'capacidad' => 4, 'posicion_x' => 1, 'posicion_y' => 1],
            ['codigo_nombre' => 'Mesa 02', 'capacidad' => 4, 'posicion_x' => 2, 'posicion_y' => 1],
            ['codigo_nombre' => 'Mesa 03', 'capacidad' => 6, 'posicion_x' => 3, 'posicion_y' => 1],
            ['codigo_nombre' => 'Mesa 04', 'capacidad' => 4, 'posicion_x' => 1, 'posicion_y' => 2],
            ['codigo_nombre' => 'Mesa 05', 'capacidad' => 4, 'posicion_x' => 2, 'posicion_y' => 2],
            ['codigo_nombre' => 'Mesa 06', 'capacidad' => 8, 'posicion_x' => 3, 'posicion_y' => 2],
        ];

        foreach ($mesasSalon as $m) {
            Mesa::firstOrCreate(
                ['zona_id' => $salon->id, 'codigo_nombre' => $m['codigo_nombre']],
                [
                    'capacidad' => $m['capacidad'],
                    'estado' => Mesa::ESTADO_LIBRE,
                    'posicion_x' => $m['posicion_x'],
                    'posicion_y' => $m['posicion_y'],
                    'activo' => true,
                ]
            );
        }

        // 2. Zona: Terraza Exterior
        $terraza = ZonaSalon::firstOrCreate(
            ['nombre' => 'Terraza Exterior'],
            ['orden' => 2, 'activo' => true]
        );

        $mesasTerraza = [
            ['codigo_nombre' => 'Mesa T-01', 'capacidad' => 4, 'posicion_x' => 1, 'posicion_y' => 1],
            ['codigo_nombre' => 'Mesa T-02', 'capacidad' => 4, 'posicion_x' => 2, 'posicion_y' => 1],
            ['codigo_nombre' => 'Mesa T-03', 'capacidad' => 4, 'posicion_x' => 3, 'posicion_y' => 1],
            ['codigo_nombre' => 'Mesa T-04', 'capacidad' => 6, 'posicion_x' => 4, 'posicion_y' => 1],
        ];

        foreach ($mesasTerraza as $m) {
            Mesa::firstOrCreate(
                ['zona_id' => $terraza->id, 'codigo_nombre' => $m['codigo_nombre']],
                [
                    'capacidad' => $m['capacidad'],
                    'estado' => Mesa::ESTADO_LIBRE,
                    'posicion_x' => $m['posicion_x'],
                    'posicion_y' => $m['posicion_y'],
                    'activo' => true,
                ]
            );
        }

        // 3. Zona: Barra & Coctelería
        $barra = ZonaSalon::firstOrCreate(
            ['nombre' => 'Barra & Coctelería'],
            ['orden' => 3, 'activo' => true]
        );

        $mesasBarra = [
            ['codigo_nombre' => 'Puesto B-01', 'capacidad' => 2, 'posicion_x' => 1, 'posicion_y' => 1],
            ['codigo_nombre' => 'Puesto B-02', 'capacidad' => 2, 'posicion_x' => 2, 'posicion_y' => 1],
            ['codigo_nombre' => 'Puesto B-03', 'capacidad' => 2, 'posicion_x' => 3, 'posicion_y' => 1],
            ['codigo_nombre' => 'Puesto B-04', 'capacidad' => 2, 'posicion_x' => 4, 'posicion_y' => 1],
        ];

        foreach ($mesasBarra as $m) {
            Mesa::firstOrCreate(
                ['zona_id' => $barra->id, 'codigo_nombre' => $m['codigo_nombre']],
                [
                    'capacidad' => $m['capacidad'],
                    'estado' => Mesa::ESTADO_LIBRE,
                    'posicion_x' => $m['posicion_x'],
                    'posicion_y' => $m['posicion_y'],
                    'activo' => true,
                ]
            );
        }
    }
}
