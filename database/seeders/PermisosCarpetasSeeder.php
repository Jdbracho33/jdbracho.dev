<?php

namespace Database\Seeders;

use App\Models\Permiso;
use Illuminate\Database\Seeder;

/**
 * Seeder de Permisos Granulares por Carpeta y Módulo (Estilo Coderfree).
 */
class PermisosCarpetasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $carpetas = [
            ['clave' => 'usuarios', 'nombre' => 'Usuarios y Seguridad'],
            ['clave' => 'inventario', 'nombre' => 'Control de Inventario'],
            ['clave' => 'categorias', 'nombre' => 'Categorías de Productos'],
            ['clave' => 'productos', 'nombre' => 'Catálogo de Productos'],
            ['clave' => 'precios', 'nombre' => 'Lista de Precios y Costos'],
            ['clave' => 'monedas', 'nombre' => 'Monedas y Tasas de Cambio'],
            ['clave' => 'ventas', 'nombre' => 'Facturación y Ventas (POS)'],
            ['clave' => 'vendedores_cajas', 'nombre' => 'Vendedores y Cajas'],
            ['clave' => 'contabilidad', 'nombre' => 'Contabilidad y Auditoría'],
            ['clave' => 'nomina', 'nombre' => 'Nómina y Recursos Humanos'],
            ['clave' => 'empresa', 'nombre' => 'Datos de la Empresa y Local'],
            ['clave' => 'restaurante', 'nombre' => 'Salón, Mesas y Restaurante'],
        ];

        $acciones = [
            'revisar' => 'Permite consultar y visualizar',
            'modificar' => 'Permite crear y editar registros en',
            'auditar' => 'Permite anular, supervisar y auditar transacciones en',
        ];

        foreach ($carpetas as $carpeta) {
            foreach ($acciones as $acc => $descripcionAccion) {
                $clave = "{$carpeta['clave']}.{$acc}";
                Permiso::firstOrCreate(
                    ['clave' => $clave],
                    [
                        'nombre' => ucfirst($acc) . ' ' . $carpeta['nombre'],
                        'modulo' => strtoupper($carpeta['clave']),
                        'descripcion' => "{$descripcionAccion} la carpeta de {$carpeta['nombre']}",
                    ]
                );
            }
        }

        // Garantizar que Super Administrador y Administrador posean todos los permisos de carpetas
        $todosPermisosIds = Permiso::pluck('id')->toArray();
        if ($rolSuperAdmin = \App\Models\Rol::where('nombre', 'Super Administrador')->first()) {
            $rolSuperAdmin->permisos()->syncWithoutDetaching($todosPermisosIds);
        }
        if ($rolAdmin = \App\Models\Rol::where('nombre', 'Administrador')->first()) {
            $rolAdmin->permisos()->syncWithoutDetaching($todosPermisosIds);
        }
    }
}
