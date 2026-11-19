<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder Principal al estilo Coderfree (Víctor Arana).
 * Orquesta la carga ordenada de todos los módulos del ERP.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // 1. Seguridad, Roles, Permisos y Usuario Maestro (Usuario0@usuario0.com / Usuario0)
            UsuarioSeeder::class,
            PermisosCarpetasSeeder::class,

            // 2. Monedas, Tasas de Cambio y Métodos de Pago
            MonedaSeeder::class,

            // 3. Plan de Cuentas Contables Comercial
            ContabilidadSeeder::class,

            // 4. Inventario, Unidades, Depósitos, Categorías y Productos con Stock
            InventarioSeeder::class,

            // 5. Terceros (Clientes y Proveedores)
            TerceroSeeder::class,

            // 6. Nómina y Recursos Humanos
            NominaSeeder::class,

            // 7. Ciclo ERP Completo (Compras, CxP, CxC, Cotizaciones, Cuentas Diferencial)
            ModuloErpCompletoSeeder::class,

            // 8. Módulo Gastronómico (Zonas de Salón y Mesas)
            RestauranteSeeder::class,

            // 9. Simulación Operativa Histórica (5 Días de Operaciones, Ventas, Caja, Kárdex, Asientos y Mesas Activas)
            HistorialCincoDiasSeeder::class,
        ]);
    }
}
