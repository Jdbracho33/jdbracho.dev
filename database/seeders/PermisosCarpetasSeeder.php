<?php

namespace Database\Seeders;

use App\Models\Permiso;
use App\Models\Rol;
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
            ['clave' => 'compras', 'nombre' => 'Compras y Cuentas por Pagar'],
            ['clave' => 'vendedores_cajas', 'nombre' => 'Vendedores y Cajas'],
            ['clave' => 'contabilidad', 'nombre' => 'Contabilidad y Auditoría'],
            ['clave' => 'periodos', 'nombre' => 'Períodos Fiscales'],
            ['clave' => 'nomina', 'nombre' => 'Nómina y Recursos Humanos'],
            ['clave' => 'empresa', 'nombre' => 'Datos de la Empresa y Local'],
            ['clave' => 'sistema', 'nombre' => 'Configuración del Sistema'],
            ['clave' => 'restaurante', 'nombre' => 'Salón, Mesas y Restaurante'],
            ['clave' => 'cocina', 'nombre' => 'Cocina, Recetas y Producción'],
            ['clave' => 'caja', 'nombre' => 'Cajas y Turnos'],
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

        // Permisos granulares específicos requeridos por el código
        $permisosEspecificos = [
            ['clave' => 'sistema.configurar', 'nombre' => 'Configurar Sistema y Empresa', 'modulo' => 'SISTEMA', 'descripcion' => 'Permite configurar los parámetros del sistema, membrete fiscal y sucursales'],
            ['clave' => 'ventas.modificar', 'nombre' => 'Modificar Ventas y Cotizaciones', 'modulo' => 'VENTAS', 'descripcion' => 'Permite modificar ventas, presupuestos y cotizaciones'],
            ['clave' => 'categorias.revisar', 'nombre' => 'Revisar Categorías', 'modulo' => 'CATEGORIAS', 'descripcion' => 'Permite consultar y visualizar categorías de productos'],
            ['clave' => 'categorias.modificar', 'nombre' => 'Modificar Categorías', 'modulo' => 'CATEGORIAS', 'descripcion' => 'Permite editar y actualizar categorías existentes'],
            ['clave' => 'categorias.crear', 'nombre' => 'Crear Categorías', 'modulo' => 'CATEGORIAS', 'descripcion' => 'Permite registrar nuevas categorías de productos'],
            ['clave' => 'compras.modificar', 'nombre' => 'Modificar Compras', 'modulo' => 'COMPRAS', 'descripcion' => 'Permite modificar registros de compras y cuentas por pagar'],
            ['clave' => 'contabilidad.modificar', 'nombre' => 'Modificar Contabilidad', 'modulo' => 'CONTABILIDAD', 'descripcion' => 'Permite editar asientos contables y catálogo de cuentas'],
            ['clave' => 'ventas.auditar', 'nombre' => 'Auditar Ventas', 'modulo' => 'VENTAS', 'descripcion' => 'Permite auditar, anular y supervisar operaciones de venta'],
            ['clave' => 'inventario.modificar', 'nombre' => 'Modificar Inventario', 'modulo' => 'INVENTARIO', 'descripcion' => 'Permite registrar entradas, salidas y ajustes de stock'],
            ['clave' => 'monedas.revisar', 'nombre' => 'Revisar Monedas y Tasas', 'modulo' => 'MONEDAS', 'descripcion' => 'Permite consultar divisas y cotizaciones oficiales'],
            ['clave' => 'monedas.modificar', 'nombre' => 'Modificar Monedas y Tasas', 'modulo' => 'MONEDAS', 'descripcion' => 'Permite actualizar tasas de cambio y registrar cuentas bancarias'],
            ['clave' => 'nomina.modificar', 'nombre' => 'Modificar Nómina', 'modulo' => 'NOMINA', 'descripcion' => 'Permite procesar recibos, nómina y conceptos parafiscales'],
            ['clave' => 'precios.revisar', 'nombre' => 'Revisar Precios y Costos', 'modulo' => 'PRECIOS', 'descripcion' => 'Permite visualizar listas de precios y márgenes de ganancia'],
            ['clave' => 'precios.modificar', 'nombre' => 'Modificar Precios y Márgenes', 'modulo' => 'PRECIOS', 'descripcion' => 'Permite modificar precios de venta y márgenes comerciales'],
            ['clave' => 'precios.auditar', 'nombre' => 'Auditar Costos y Rentabilidad', 'modulo' => 'PRECIOS', 'descripcion' => 'Permite auditar costos promedio ponderados y márgenes'],
            ['clave' => 'productos.revisar', 'nombre' => 'Revisar Catálogo de Productos', 'modulo' => 'PRODUCTOS', 'descripcion' => 'Permite visualizar artículos, códigos y existencias'],
            ['clave' => 'productos.modificar', 'nombre' => 'Modificar Fichas de Productos', 'modulo' => 'PRODUCTOS', 'descripcion' => 'Permite editar productos, presentaciones y combos'],
            ['clave' => 'productos.crear', 'nombre' => 'Crear Nuevos Productos', 'modulo' => 'PRODUCTOS', 'descripcion' => 'Permite dar de alta nuevos productos en el catálogo'],
            ['clave' => 'usuarios.modificar', 'nombre' => 'Modificar Usuarios y Accesos', 'modulo' => 'USUARIOS', 'descripcion' => 'Permite editar operadores, roles y asignaciones'],
            ['clave' => 'caja.supervisar', 'nombre' => 'Supervisar Cajas y Arqueos', 'modulo' => 'CAJA', 'descripcion' => 'Permite supervisar aperturas, sangrías y cierres de turno'],
            ['clave' => 'restaurante.modificar', 'nombre' => 'Modificar Salón y Mesas', 'modulo' => 'RESTAURANTE', 'descripcion' => 'Permite modificar configuración de mesas, comandas y salón'],
            ['clave' => 'periodos.cerrar', 'nombre' => 'Cerrar Períodos Fiscales', 'modulo' => 'CONTABILIDAD', 'descripcion' => 'Permite ejecutar el cierre mensual o anual de períodos contables'],
        ];

        foreach ($permisosEspecificos as $p) {
            Permiso::firstOrCreate(['clave' => $p['clave']], $p);
        }

        // Asignación coherente por rol según mínimo privilegio
        $this->asignarPermisosARoles();
    }

    private function asignarPermisosARoles(): void
    {
        $todosPermisos = Permiso::all();
        $todosPermisosIds = $todosPermisos->pluck('id')->toArray();
        $permisosPorClave = $todosPermisos->pluck('id', 'clave')->toArray();

        // 1. Super Administrador y Administrador: Acceso a todos los permisos
        if ($rolSuperAdmin = Rol::where('nombre', 'Super Administrador')->first()) {
            $rolSuperAdmin->permisos()->syncWithoutDetaching($todosPermisosIds);
        }
        if ($rolAdmin = Rol::where('nombre', 'Administrador')->first()) {
            $rolAdmin->permisos()->syncWithoutDetaching($todosPermisosIds);
        }

        // 2. Cajero: Venta, cobro, consulta de catálogo y precios, apertura y cierre de caja
        if ($rolCajero = Rol::where('nombre', 'Cajero')->first()) {
            $clavesCajero = [
                'ventas.revisar', 'ventas.crear', 'ventas.cobrar', 'ventas.modificar',
                'clientes.crear', 'sucursales.cambiar',
                'caja.abrir', 'caja.cerrar', 'caja.revisar',
                'productos.revisar', 'categorias.revisar', 'monedas.revisar', 'precios.revisar',
            ];
            $ids = array_values(array_filter(array_map(fn($c) => $permisosPorClave[$c] ?? null, $clavesCajero)));
            $rolCajero->permisos()->syncWithoutDetaching($ids);
        }

        // 3. Almacenista: Control de compras, inventario, Kárdex, traslados, ajustes y productos
        if ($rolAlmacen = Rol::where('nombre', 'Almacenista')->first()) {
            $clavesAlmacen = [
                'inventario.revisar', 'inventario.modificar', 'inventario.ajustar', 'inventario.trasladar', 'inventario.conteo',
                'productos.revisar', 'productos.crear', 'productos.modificar', 'productos.gestionar',
                'categorias.revisar', 'categorias.crear', 'categorias.modificar',
                'compras.revisar', 'compras.crear', 'compras.modificar',
                'precios.revisar', 'monedas.revisar',
            ];
            $ids = array_values(array_filter(array_map(fn($c) => $permisosPorClave[$c] ?? null, $clavesAlmacen)));
            $rolAlmacen->permisos()->syncWithoutDetaching($ids);
        }

        // 4. Contador: Control financiero, asientos, libros fiscales, períodos y nómina
        if ($rolContador = Rol::where('nombre', 'Contador')->first()) {
            $clavesContador = [
                'contabilidad.revisar', 'contabilidad.modificar', 'contabilidad.plan_cuentas', 'contabilidad.asientos',
                'contabilidad.libros_seniat', 'contabilidad.estados_financieros', 'contabilidad.cerrar_periodo',
                'periodos.revisar', 'periodos.cerrar',
                'compras.revisar', 'compras.modificar',
                'ventas.revisar', 'ventas.auditar',
                'nomina.revisar', 'nomina.modificar',
                'monedas.revisar', 'monedas.modificar',
                'precios.revisar', 'precios.auditar',
            ];
            $ids = array_values(array_filter(array_map(fn($c) => $permisosPorClave[$c] ?? null, $clavesContador)));
            $rolContador->permisos()->syncWithoutDetaching($ids);
        }

        // 5. Mesonero: Control de mesas, comandas y división de cuentas en modo Restaurante
        if ($rolMesonero = Rol::where('nombre', 'Mesonero')->first()) {
            $clavesMesonero = [
                'restaurante.revisar', 'restaurante.modificar', 'restaurante.mesas', 'restaurante.comandar', 'restaurante.dividir_cuenta',
                'productos.revisar',
            ];
            $ids = array_values(array_filter(array_map(fn($c) => $permisosPorClave[$c] ?? null, $clavesMesonero)));
            $rolMesonero->permisos()->syncWithoutDetaching($ids);
        }

        // 6. Cocinero: Control de recetas, preparación de platos y consumo de insumos de cocina
        if ($rolCocinero = Rol::where('nombre', 'Cocinero')->first()) {
            $clavesCocinero = [
                'cocina.revisar', 'cocina.reportar', 'cocina.recetas',
                'restaurante.revisar',
                'productos.revisar', 'inventario.revisar',
            ];
            $ids = array_values(array_filter(array_map(fn($c) => $permisosPorClave[$c] ?? null, $clavesCocinero)));
            $rolCocinero->permisos()->syncWithoutDetaching($ids);
        }
    }
}
