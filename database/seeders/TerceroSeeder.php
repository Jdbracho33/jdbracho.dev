<?php

namespace Database\Seeders;

use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Proveedor;
use App\Models\Vendedor;
use Illuminate\Database\Seeder;

/**
 * Seeder de Terceros (Clientes y Proveedores).
 */
class TerceroSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Cliente Maestro: Consumidor Final / Ventas de Contado (firstOrCreate evita UniqueConstraintViolationException)
        Cliente::firstOrCreate(
            ['numero_documento' => 'V-99999999'],
            [
                'tipo_documento' => 'V',
                'nombre_razon_social' => 'CLIENTE CONTADO / CONSUMIDOR FINAL',
                'direccion' => 'Ciudad',
                'telefono' => '0000-0000000',
                'email' => 'contado@erp.local',
                'dias_credito' => 0,
                'limite_credito' => 0,
                'saldo_pendiente' => 0,
                'cuenta_contable_codigo' => '1.1.02.01.001',
                'activo' => true,
            ]
        );

        // 2. Clientes adicionales con Factory solo si no existen
        if (Cliente::count() <= 1) {
            Cliente::factory()->count(15)->create();
        }

        // 3. Proveedores con Factory solo si no existen
        if (Proveedor::count() === 0) {
            Proveedor::factory()->count(10)->create();
        }

        // 4. Vendedores Principales por Defecto
        Vendedor::firstOrCreate(
            ['codigo' => 'VEN-001'],
            [
                'nombre' => 'Vendedor 01 - Mostrador General',
                'cedula' => 'V-10000001',
                'telefono' => '0414-0000001',
                'comision_porcentaje' => 0.00,
                'activo' => true,
            ]
        );
        Vendedor::firstOrCreate(
            ['codigo' => 'VEN-002'],
            [
                'nombre' => 'Vendedor 02 - Asesor de Ventas',
                'cedula' => 'V-10000002',
                'telefono' => '0414-0000002',
                'comision_porcentaje' => 3.00,
                'activo' => true,
            ]
        );

        // 5. Cajas / Terminales Principales por Defecto
        Caja::firstOrCreate(
            ['codigo' => 'CAJA-01'],
            [
                'nombre' => 'Caja 01 - Principal',
                'descripcion' => 'Mostrador Central - Planta Baja',
                'activa' => true,
            ]
        );
        Caja::firstOrCreate(
            ['codigo' => 'CAJA-02'],
            [
                'nombre' => 'Caja 02 - Secundaria',
                'descripcion' => 'Estación de Cobro Rápido',
                'activa' => true,
            ]
        );
    }
}
