<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\BitacoraAuditoria;
use App\Models\Caja;
use App\Models\ConfiguracionSistema;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Vendedor;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Seeder al estilo Coderfree para Usuarios, Roles y Permisos.
 * Implementa de manera OBLIGATORIA el usuario maestro:
 * Correo: Usuario0@usuario0.com / Password: Usuario0 / Rol: Administrador
 * Y plantilla completa de 5 usuarios por cada rol operativo (20 en total)
 * con antigüedad demostrable de más de un mes de uso continuo.
 */
class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Creación de Roles Principales (firstOrCreate evita UniqueConstraintViolationException)
        $rolSuperAdmin = Rol::firstOrCreate(
            ['nombre' => 'Super Administrador'],
            ['descripcion' => 'Control técnico supremo, interruptor de licencia/bloqueo y gestión de servidor']
        );

        $rolAdmin = Rol::firstOrCreate(
            ['nombre' => 'Administrador'],
            ['descripcion' => 'Acceso administrativo comercial a todos los módulos del ERP']
        );

        $rolCajero = Rol::firstOrCreate(
            ['nombre' => 'Cajero'],
            ['descripcion' => 'Acceso al módulo de Punto de Venta (POS) y facturación']
        );

        $rolAlmacen = Rol::firstOrCreate(
            ['nombre' => 'Almacenista'],
            ['descripcion' => 'Control de inventario, entradas, salidas y transferencias']
        );

        $rolContador = Rol::firstOrCreate(
            ['nombre' => 'Contador'],
            ['descripcion' => 'Gestión contable, catálogo de cuentas, balances y libros fiscales']
        );

        $rolMesonero = Rol::firstOrCreate(
            ['nombre' => 'Mesonero'],
            ['descripcion' => 'Atención de salón, mesas, comandas y división de cuentas en modo Restaurante/Híbrido']
        );

        $rolCocinero = Rol::firstOrCreate(
            ['nombre' => 'Cocinero'],
            ['descripcion' => 'Personal de cocina encargado de preparación de platillos, recetas y reporte de consumo de insumos']
        );

        // 2. Definición de Permisos Granulares por Módulo (compatibles con Panel de Carpetas y Barra Lateral)
        $modulosCarpetas = [
            'carpetas' => 'Panel de Carpetas',
            'usuarios' => 'Usuarios y Seguridad',
            'inventario' => 'Control de Inventario',
            'categorias' => 'Categorías de Productos',
            'productos' => 'Catálogo de Productos',
            'precios' => 'Lista de Precios y Costos',
            'monedas' => 'Monedas y Tasas de Cambio',
            'ventas' => 'Facturación y Ventas (POS)',
            'compras' => 'Compras y Cuentas por Pagar',
            'contabilidad' => 'Contabilidad y Auditoría',
            'nomina' => 'Nómina y Recursos Humanos',
            'empresa' => 'Datos de la Empresa y Local',
            'restaurante' => 'Módulo Restaurante y Mesas',
            'cocina' => 'Cocina, Recetas y Producción',
        ];

        $acciones = ['revisar', 'modificar', 'auditar'];
        $todosLosPermisosIds = [];
        $permisosPorClave = [];

        foreach ($modulosCarpetas as $claveModulo => $nombreModulo) {
            foreach ($acciones as $acc) {
                $clave = "{$claveModulo}.{$acc}";
                $permiso = Permiso::firstOrCreate(
                    ['clave' => $clave],
                    [
                        'nombre' => ucfirst($acc) . ' ' . $nombreModulo,
                        'modulo' => strtoupper($claveModulo),
                        'descripcion' => "Permite {$acc} en el módulo de {$nombreModulo}",
                    ]
                );
                $todosLosPermisosIds[] = $permiso->id;
                $permisosPorClave[$clave] = $permiso->id;
            }
        }

        // Permisos granulares operativos y de seguridad adicionales
        $permisosAdicionales = [
            // Caja
            ['clave' => 'caja.abrir', 'nombre' => 'Abrir Caja / Turno', 'modulo' => 'CAJA', 'descripcion' => 'Apertura inicial de turno con fondo de caja'],
            ['clave' => 'caja.cerrar', 'nombre' => 'Cerrar Caja / Arqueo', 'modulo' => 'CAJA', 'descripcion' => 'Cierre de turno y arqueo final de caja'],
            ['clave' => 'caja.sangria', 'nombre' => 'Realizar Sangría de Caja', 'modulo' => 'CAJA', 'descripcion' => 'Retiro de efectivo o avance de caja'],

            // Ventas
            ['clave' => 'ventas.crear', 'nombre' => 'Crear Ventas en POS', 'modulo' => 'VENTAS', 'descripcion' => 'Generar nuevas ventas en mostrador'],
            ['clave' => 'ventas.cobrar', 'nombre' => 'Cobrar Facturas Multimoneda', 'modulo' => 'VENTAS', 'descripcion' => 'Registrar cobros en Bs, USD o mixto'],
            ['clave' => 'ventas.anular', 'nombre' => 'Aprobar Anulación de Factura', 'modulo' => 'VENTAS', 'descripcion' => 'Emitir Nota de Crédito y anular factura'],
            ['clave' => 'ventas.descuento_especial', 'nombre' => 'Aplicar Descuentos Especiales', 'modulo' => 'VENTAS', 'descripcion' => 'Aplicar descuentos fuera de rango comercial'],
            ['clave' => 'clientes.crear', 'nombre' => 'Crear Ficha de Clientes', 'modulo' => 'VENTAS', 'descripcion' => 'Registrar nuevos clientes en POS'],
            ['clave' => 'sucursales.cambiar', 'nombre' => 'Cambiar de Sucursal en POS', 'modulo' => 'VENTAS', 'descripcion' => 'Permite al cajero u operador conmutar libremente entre sucursales o depósitos'],

            // Compras e Inventario
            ['clave' => 'compras.crear', 'nombre' => 'Registrar Facturas de Compra', 'modulo' => 'COMPRAS', 'descripcion' => 'Asentar compras de proveedores'],
            ['clave' => 'inventario.ajustar', 'nombre' => 'Ajustes de Inventario', 'modulo' => 'INVENTARIO', 'descripcion' => 'Entradas y salidas manuales de stock'],
            ['clave' => 'inventario.trasladar', 'nombre' => 'Traslados entre Depósitos', 'modulo' => 'INVENTARIO', 'descripcion' => 'Mover stock entre sucursales'],
            ['clave' => 'inventario.conteo', 'nombre' => 'Tomas Físicas y Conteos', 'modulo' => 'INVENTARIO', 'descripcion' => 'Auditoría y conteo cíclico de stock'],
            ['clave' => 'productos.gestionar', 'nombre' => 'Gestionar Fichas de Productos', 'modulo' => 'INVENTARIO', 'descripcion' => 'Crear y editar códigos, categorías y unidades'],

            // Contabilidad
            ['clave' => 'contabilidad.plan_cuentas', 'nombre' => 'Gestionar Plan de Cuentas', 'modulo' => 'CONTABILIDAD', 'descripcion' => 'Configurar catálogo contable VEN-NIF'],
            ['clave' => 'contabilidad.asientos', 'nombre' => 'Asientos Contables Manuales', 'modulo' => 'CONTABILIDAD', 'descripcion' => 'Crear y asentar comprobantes de diario'],
            ['clave' => 'contabilidad.libros_seniat', 'nombre' => 'Libros Fiscales SENIAT', 'modulo' => 'CONTABILIDAD', 'descripcion' => 'Generar Libros de Compras y Ventas'],
            ['clave' => 'contabilidad.estados_financieros', 'nombre' => 'Estados Financieros', 'modulo' => 'CONTABILIDAD', 'descripcion' => 'Balance General y Estado de Resultados'],
            ['clave' => 'contabilidad.cerrar_periodo', 'nombre' => 'Cerrar Períodos Fiscales', 'modulo' => 'CONTABILIDAD', 'descripcion' => 'Bloqueo duro mensual de períodos fiscales'],

            // Restaurante
            ['clave' => 'restaurante.mesas', 'nombre' => 'Gestionar Mapa de Mesas', 'modulo' => 'RESTAURANTE', 'descripcion' => 'Asignar, unir y liberar mesas de salón'],
            ['clave' => 'restaurante.comandar', 'nombre' => 'Comandar Pedidos', 'modulo' => 'RESTAURANTE', 'descripcion' => 'Tomar comandas y enviar a cocina/barra'],
            ['clave' => 'restaurante.dividir_cuenta', 'nombre' => 'Dividir Cuentas de Mesa', 'modulo' => 'RESTAURANTE', 'descripcion' => 'Separar consumo por partes o renglones'],

            // Cocina & Recetas
            ['clave' => 'cocina.revisar', 'nombre' => 'Consultar Cocina y Recetas', 'modulo' => 'COCINA', 'descripcion' => 'Permite consultar platillos, recetas y órdenes de cocina'],
            ['clave' => 'cocina.reportar', 'nombre' => 'Reportar Producción de Cocina', 'modulo' => 'COCINA', 'descripcion' => 'Permite reportar platos preparados y consumo de insumos del inventario'],
            ['clave' => 'cocina.recetas', 'nombre' => 'Gestionar Recetas y Escandallos', 'modulo' => 'COCINA', 'descripcion' => 'Permite crear, modificar y eliminar recetas y formulaciones'],

            // Exclusivos Super Administrador
            ['clave' => 'periodos.reabrir', 'nombre' => 'Reabrir Períodos Fiscales Cerrados', 'modulo' => 'SEGURIDAD', 'descripcion' => 'Reapertura técnica excepcional de meses cerrados'],
            ['clave' => 'sistema.arquitectura', 'nombre' => 'Configuración de Arquitectura', 'modulo' => 'SEGURIDAD', 'descripcion' => 'Parámetros técnicos de infraestructura y licencias'],
            ['clave' => 'sistema.respaldos_tecnicos', 'nombre' => 'Respaldos Técnicos y Dumps', 'modulo' => 'SEGURIDAD', 'descripcion' => 'Descarga y compactación de base de datos'],
            ['clave' => 'auditoria.purgar', 'nombre' => 'Control de Bitácoras Forenses', 'modulo' => 'SEGURIDAD', 'descripcion' => 'Supervisión de registros de auditoría'],
        ];

        foreach ($permisosAdicionales as $pDato) {
            $permiso = Permiso::firstOrCreate(
                ['clave' => $pDato['clave']],
                [
                    'nombre' => $pDato['nombre'],
                    'modulo' => $pDato['modulo'],
                    'descripcion' => $pDato['descripcion'],
                ]
            );
            $todosLosPermisosIds[] = $permiso->id;
            $permisosPorClave[$pDato['clave']] = $permiso->id;
        }

        // 1. Super Administrador: Posee todos los permisos de forma absoluta
        $rolSuperAdmin->permisos()->sync($todosLosPermisosIds);

        // 2. Administrador: Gestión comercial y operativa amplia, pero sin permisos técnicos exclusivos
        $permisosAdmin = array_values(array_filter($permisosPorClave, function ($clave) {
            return !in_array($clave, [
                'periodos.reabrir',
                'sistema.arquitectura',
                'sistema.respaldos_tecnicos',
                'auditoria.purgar',
            ]);
        }, ARRAY_FILTER_USE_KEY));
        $rolAdmin->permisos()->sync($permisosAdmin);

        // 3. Cajero: Operación estricta de punto de venta, cobros y clientes
        $permisosCajero = array_values(array_filter([
            $permisosPorClave['caja.abrir'] ?? null,
            $permisosPorClave['caja.cerrar'] ?? null,
            $permisosPorClave['ventas.crear'] ?? null,
            $permisosPorClave['ventas.cobrar'] ?? null,
            $permisosPorClave['clientes.crear'] ?? null,
            $permisosPorClave['ventas.revisar'] ?? null,
            $permisosPorClave['productos.revisar'] ?? null,
            $permisosPorClave['monedas.revisar'] ?? null,
            $permisosPorClave['sucursales.cambiar'] ?? null,
        ]));
        $rolCajero->permisos()->sync($permisosCajero);

        // 4. Almacenista: Control de compras, traslados, ajustes y productos
        $permisosAlmacen = array_values(array_filter([
            $permisosPorClave['compras.crear'] ?? null,
            $permisosPorClave['compras.revisar'] ?? null,
            $permisosPorClave['inventario.ajustar'] ?? null,
            $permisosPorClave['inventario.trasladar'] ?? null,
            $permisosPorClave['inventario.conteo'] ?? null,
            $permisosPorClave['productos.gestionar'] ?? null,
            $permisosPorClave['productos.revisar'] ?? null,
            $permisosPorClave['inventario.revisar'] ?? null,
            $permisosPorClave['categorias.revisar'] ?? null,
        ]));
        $rolAlmacen->permisos()->sync($permisosAlmacen);

        // 5. Contador: Control financiero, asientos, libros fiscales y estados de resultados
        $permisosContador = array_values(array_filter([
            $permisosPorClave['contabilidad.plan_cuentas'] ?? null,
            $permisosPorClave['contabilidad.asientos'] ?? null,
            $permisosPorClave['contabilidad.libros_seniat'] ?? null,
            $permisosPorClave['contabilidad.estados_financieros'] ?? null,
            $permisosPorClave['contabilidad.cerrar_periodo'] ?? null,
            $permisosPorClave['contabilidad.revisar'] ?? null,
            $permisosPorClave['contabilidad.modificar'] ?? null,
            $permisosPorClave['precios.revisar'] ?? null,
            $permisosPorClave['monedas.revisar'] ?? null,
            $permisosPorClave['nomina.revisar'] ?? null,
        ]));
        $rolContador->permisos()->sync($permisosContador);

        // 6. Mesonero: Control de mesas, comandas y división de cuentas en modo Restaurante
        $permisosMesonero = array_values(array_filter([
            $permisosPorClave['restaurante.mesas'] ?? null,
            $permisosPorClave['restaurante.comandar'] ?? null,
            $permisosPorClave['restaurante.dividir_cuenta'] ?? null,
            $permisosPorClave['productos.revisar'] ?? null,
        ]));
        $rolMesonero->permisos()->sync($permisosMesonero);

        // 7. Cocinero: Control de recetas, preparación de platos y consumo de insumos de cocina
        $permisosCocinero = array_values(array_filter([
            $permisosPorClave['cocina.revisar'] ?? null,
            $permisosPorClave['cocina.reportar'] ?? null,
            $permisosPorClave['cocina.recetas'] ?? null,
            $permisosPorClave['productos.revisar'] ?? null,
            $permisosPorClave['inventario.revisar'] ?? null,
            $permisosPorClave['restaurante.revisar'] ?? null,
        ]));
        $rolCocinero->permisos()->sync($permisosCocinero);

        // Configuración de Licencia Holgada para 50 usuarios
        $config = ConfiguracionSistema::obtener();
        $config->update([
            'limite_usuarios' => 50,
            'plan_licencia' => 'CORPORATIVO',
            'limite_cajas' => 10,
        ]);

        // 7. CREACIÓN DEL USUARIO SUPER ADMINISTRADOR (Usuario0 - ACCESO MAESTRO SECRETO)
        $fechaSuperAdmin = Carbon::now()->subDays(65)->subHours(4);
        $usuarioSuperAdmin = Usuario::firstOrNew(['email' => 'Usuario0@usuario0.com']);
        $usuarioSuperAdmin->nombre = 'Usuario0 (Super Administrador)';
        $usuarioSuperAdmin->cedula = 'V-00000000';
        $usuarioSuperAdmin->telefono = '0412-0000000';
        $usuarioSuperAdmin->direccion = 'Centro de Datos Principal';
        $usuarioSuperAdmin->password = Hash::make('Usuario0');
        $usuarioSuperAdmin->pin_autorizacion = Hash::make('1234');
        $usuarioSuperAdmin->activo = true;
        $usuarioSuperAdmin->email_verificado_en = $fechaSuperAdmin;
        $usuarioSuperAdmin->created_at = $fechaSuperAdmin;
        $usuarioSuperAdmin->updated_at = Carbon::now()->subDays(10);
        $usuarioSuperAdmin->save();
        $usuarioSuperAdmin->roles()->sync([$rolSuperAdmin->id]);

        // 8. CREACIÓN DEL USUARIO ADMINISTRADOR GENERAL DEL NEGOCIO
        $fechaAdmin = Carbon::now()->subDays(60)->subHours(2);
        $usuarioAdmin = Usuario::firstOrNew(['email' => 'admin@admin.com']);
        $usuarioAdmin->nombre = 'Administrador General';
        $usuarioAdmin->cedula = 'V-14555666';
        $usuarioAdmin->telefono = '0414-3332211';
        $usuarioAdmin->direccion = 'Torre Gerencial Caracas, Piso 12';
        $usuarioAdmin->password = Hash::make('admin123');
        $usuarioAdmin->pin_autorizacion = Hash::make('1234');
        $usuarioAdmin->activo = true;
        $usuarioAdmin->email_verificado_en = $fechaAdmin;
        $usuarioAdmin->created_at = $fechaAdmin;
        $usuarioAdmin->updated_at = Carbon::now()->subDays(5);
        $usuarioAdmin->save();
        $usuarioAdmin->roles()->syncWithoutDetaching([$rolAdmin->id]);

        // 9. PLANTILLA DE 5 USUARIOS POR CADA ROL OPERATIVO (20 USUARIOS EN TOTAL)
        // Fechas de registro distribuidas entre 34 y 52 días de antigüedad (más de un mes de uso)
        $usuariosPorRol = [
            'Cajero' => [
                'rol' => $rolCajero,
                'usuarios' => [
                    [
                        'email' => 'cajero@empresa.com',
                        'nombre' => 'Carlos Mendoza (Cajero Principal)',
                        'cedula' => 'V-20111222',
                        'telefono' => '0414-1112233',
                        'direccion' => 'Av. Bolívar, Edf. Centro, Caracas',
                        'antiguedad_dias' => 50,
                        'caja_codigo' => 'CAJA-01',
                        'caja_nombre' => 'Caja Mostrador 01',
                        'vendedor_codigo' => 'VEN-001',
                    ],
                    [
                        'email' => 'valeria.cajero@empresa.com',
                        'nombre' => 'Valeria Gómez (Cajero Turno Mañana)',
                        'cedula' => 'V-22333444',
                        'telefono' => '0412-2223344',
                        'direccion' => 'Urb. El Rosal, Chacao, Caracas',
                        'antiguedad_dias' => 46,
                        'caja_codigo' => 'CAJA-02',
                        'caja_nombre' => 'Caja Rápida 02',
                        'vendedor_codigo' => 'VEN-002',
                    ],
                    [
                        'email' => 'roberto.cajero@empresa.com',
                        'nombre' => 'Roberto Castillo (Cajero Turno Tarde)',
                        'cedula' => 'V-24555666',
                        'telefono' => '0424-3334455',
                        'direccion' => 'Av. Sucre, Los Dos Caminos, Miranda',
                        'antiguedad_dias' => 43,
                        'caja_codigo' => 'CAJA-03',
                        'caja_nombre' => 'Caja Secundaria 03',
                        'vendedor_codigo' => 'VEN-003',
                    ],
                    [
                        'email' => 'daniela.cajero@empresa.com',
                        'nombre' => 'Daniela Rivas (Cajero Fin de Semana)',
                        'cedula' => 'V-25777888',
                        'telefono' => '0416-4445566',
                        'direccion' => 'Colinas de Bello Monte, Baruta',
                        'antiguedad_dias' => 39,
                        'caja_codigo' => 'CAJA-04',
                        'caja_nombre' => 'Caja Eventos 04',
                        'vendedor_codigo' => 'VEN-004',
                    ],
                    [
                        'email' => 'luis.cajero@empresa.com',
                        'nombre' => 'Luis Fernández (Cajero Auxiliar / Bóveda)',
                        'cedula' => 'V-26999000',
                        'telefono' => '0414-5556677',
                        'direccion' => 'La Candelaria, Caracas',
                        'antiguedad_dias' => 35,
                        'caja_codigo' => 'CAJA-05',
                        'caja_nombre' => 'Caja Auxiliar 05',
                        'vendedor_codigo' => 'VEN-005',
                    ],
                ],
            ],
            'Almacenista' => [
                'rol' => $rolAlmacen,
                'usuarios' => [
                    [
                        'email' => 'almacen@empresa.com',
                        'nombre' => 'Pedro Morales (Jefe de Almacén Central)',
                        'cedula' => 'V-18222333',
                        'telefono' => '0414-6667788',
                        'direccion' => 'Zona Industrial La Yaguara, Caracas',
                        'antiguedad_dias' => 52,
                    ],
                    [
                        'email' => 'jorge.almacen@empresa.com',
                        'nombre' => 'Jorge Hernández (Encargado de Despacho)',
                        'cedula' => 'V-19444555',
                        'telefono' => '0412-7778899',
                        'direccion' => 'Av. Principal de Los Ruices, Caracas',
                        'antiguedad_dias' => 48,
                    ],
                    [
                        'email' => 'miguel.almacen@empresa.com',
                        'nombre' => 'Miguel Ángel Blanco (Recepción de Mercancía)',
                        'cedula' => 'V-21666777',
                        'telefono' => '0424-8889900',
                        'direccion' => 'Guatire, Centro Logístico, Miranda',
                        'antiguedad_dias' => 44,
                    ],
                    [
                        'email' => 'ramon.almacen@empresa.com',
                        'nombre' => 'Ramón Gutiérrez (Control de Lotes y Mermas)',
                        'cedula' => 'V-23888999',
                        'telefono' => '0416-9990011',
                        'direccion' => 'Carrizal, Altos Mirandinos',
                        'antiguedad_dias' => 40,
                    ],
                    [
                        'email' => 'jose.almacen@empresa.com',
                        'nombre' => 'José Gregorio Soto (Almacenista Sucursal Valencia)',
                        'cedula' => 'V-25000111',
                        'telefono' => '0414-0001122',
                        'direccion' => 'Zona Industrial Castillito, Valencia',
                        'antiguedad_dias' => 36,
                    ],
                ],
            ],
            'Contador' => [
                'rol' => $rolContador,
                'usuarios' => [
                    [
                        'email' => 'contador@empresa.com',
                        'nombre' => 'Lic. María Elena Delgado (Contadora Principal)',
                        'cedula' => 'V-15333444',
                        'telefono' => '0414-2223344',
                        'direccion' => 'Las Mercedes, Caracas',
                        'antiguedad_dias' => 53,
                    ],
                    [
                        'email' => 'fernando.contador@empresa.com',
                        'nombre' => 'Lic. Fernando Colmenares (Auditor Fiscal SENIAT)',
                        'cedula' => 'V-16555666',
                        'telefono' => '0412-3334455',
                        'direccion' => 'Altamira, Caracas',
                        'antiguedad_dias' => 49,
                    ],
                    [
                        'email' => 'carmen.contador@empresa.com',
                        'nombre' => 'Lcda. Carmen Teresa Rojas (Especialista Tributario e IGTF)',
                        'cedula' => 'V-17777888',
                        'telefono' => '0424-4445566',
                        'direccion' => 'San Bernardino, Caracas',
                        'antiguedad_dias' => 45,
                    ],
                    [
                        'email' => 'gabriel.contador@empresa.com',
                        'nombre' => 'Lic. Gabriel Alvarado (Analista Cuentas por Pagar)',
                        'cedula' => 'V-19999000',
                        'telefono' => '0416-5556677',
                        'direccion' => 'Santa Mónica, Caracas',
                        'antiguedad_dias' => 41,
                    ],
                    [
                        'email' => 'patricia.contador@empresa.com',
                        'nombre' => 'Lcda. Patricia Quintero (Contabilidad de Costos VEN-NIF)',
                        'cedula' => 'V-21111222',
                        'telefono' => '0414-6667788',
                        'direccion' => 'El Cafetal, Baruta',
                        'antiguedad_dias' => 37,
                    ],
                ],
            ],
            'Mesonero' => [
                'rol' => $rolMesonero,
                'usuarios' => [
                    [
                        'email' => 'mesonero@empresa.com',
                        'nombre' => 'Andrés Eloy Martínez (Mesonero Capitán de Salón)',
                        'cedula' => 'V-22444555',
                        'telefono' => '0414-7778899',
                        'direccion' => 'Av. Francisco Solano, Sabana Grande, Caracas',
                        'antiguedad_dias' => 51,
                    ],
                    [
                        'email' => 'jesus.mesonero@empresa.com',
                        'nombre' => 'Jesús David Silva (Mesonero Salón Principal)',
                        'cedula' => 'V-23666777',
                        'telefono' => '0412-8889900',
                        'direccion' => 'Chacao, Casco Central, Miranda',
                        'antiguedad_dias' => 47,
                    ],
                    [
                        'email' => 'sofia.mesonero@empresa.com',
                        'nombre' => 'Sofía Valentina Parra (Mesonera Zona VIP / Barra)',
                        'cedula' => 'V-24888999',
                        'telefono' => '0424-9990011',
                        'direccion' => 'Bello Campo, Caracas',
                        'antiguedad_dias' => 42,
                    ],
                    [
                        'email' => 'manuel.mesonero@empresa.com',
                        'nombre' => 'Manuel Alejandro Toro (Mesonero Zona Terraza)',
                        'cedula' => 'V-26000111',
                        'telefono' => '0416-0001122',
                        'direccion' => 'Petare, El Llanito, Sucre',
                        'antiguedad_dias' => 38,
                    ],
                    [
                        'email' => 'andrea.mesonero@empresa.com',
                        'nombre' => 'Andrea Carolina Fuentes (Mesonera Turno Nocturno)',
                        'cedula' => 'V-27222333',
                        'telefono' => '0414-1112244',
                        'direccion' => 'Los Teques, Miranda',
                        'antiguedad_dias' => 34,
                    ],
                ],
            ],
            'Cocinero' => [
                'rol' => $rolCocinero,
                'usuarios' => [
                    [
                        'email' => 'cocina@empresa.com',
                        'nombre' => 'Chef Gabriel Rivas (Jefe de Cocina)',
                        'cedula' => 'V-20888999',
                        'telefono' => '0414-7778811',
                        'direccion' => 'Av. San Martín, Edf. Paraíso, Caracas',
                        'antiguedad_dias' => 50,
                    ],
                    [
                        'email' => 'mariana.cocina@empresa.com',
                        'nombre' => 'Mariana Salazar (Cocinera de Línea / Calientes)',
                        'cedula' => 'V-22111333',
                        'telefono' => '0412-8889922',
                        'direccion' => 'El Valle, Calle Real, Caracas',
                        'antiguedad_dias' => 45,
                    ],
                    [
                        'email' => 'jose.cocina@empresa.com',
                        'nombre' => 'José Vicente Peña (Cocinero / Preparación de Insumos)',
                        'cedula' => 'V-23555777',
                        'telefono' => '0424-9991133',
                        'direccion' => 'Catia, Plaza Sucre, Caracas',
                        'antiguedad_dias' => 40,
                    ],
                ],
            ],
        ];

        foreach ($usuariosPorRol as $rolNombre => $grupo) {
            $rolObj = $grupo['rol'];
            foreach ($grupo['usuarios'] as $idx => $uDato) {
                $fechaRegistro = Carbon::now()->subDays($uDato['antiguedad_dias'])->subHours(($idx + 1) * 2);
                $fechaEdicion = Carbon::now()->subDays(max(1, $uDato['antiguedad_dias'] - 20))->subHours(3);

                $usuario = Usuario::firstOrNew(['email' => $uDato['email']]);
                $usuario->nombre = $uDato['nombre'];
                $usuario->cedula = $uDato['cedula'];
                $usuario->telefono = $uDato['telefono'];
                $usuario->direccion = $uDato['direccion'];
                $usuario->password = Hash::make('12345678');
                $usuario->pin_autorizacion = Hash::make('1234');
                $usuario->activo = true;
                $usuario->email_verificado_en = $fechaRegistro->copy()->addMinutes(15);
                $usuario->created_at = $fechaRegistro;
                $usuario->updated_at = $fechaEdicion;
                $usuario->save();

                // Asociar Rol
                $usuario->roles()->syncWithoutDetaching([$rolObj->id]);

                // Asignar Vendedor y Caja si es Cajero
                if ($rolNombre === 'Cajero' && isset($uDato['caja_codigo'])) {
                    if (Schema::hasTable('vendedores')) {
                        Vendedor::firstOrCreate(
                            ['codigo' => $uDato['vendedor_codigo']],
                            [
                                'nombre' => $usuario->nombre,
                                'cedula' => $usuario->cedula,
                                'telefono' => $usuario->telefono,
                                'email' => $usuario->email,
                                'comision_porcentaje' => 2.50,
                                'activo' => true,
                                'usuario_id' => $usuario->id,
                                'created_at' => $fechaRegistro,
                                'updated_at' => $fechaEdicion,
                            ]
                        );
                    }

                    if (Schema::hasTable('cajas')) {
                        Caja::firstOrCreate(
                            ['codigo' => $uDato['caja_codigo']],
                            [
                                'nombre' => $uDato['caja_nombre'],
                                'usuario_id' => $usuario->id,
                                'activa' => true,
                                'created_at' => $fechaRegistro,
                                'updated_at' => $fechaEdicion,
                            ]
                        );
                    }
                }

                // Generar historial de bitácora y auditoría distribuido en el último mes
                $this->generarHistorialAuditoria($usuario, $rolNombre, $fechaRegistro);
            }
        }
    }

    /**
     * Genera registros históricos de auditoría que demuestran uso activo y continuo durante el último mes.
     */
    private function generarHistorialAuditoria(Usuario $usuario, string $rolNombre, Carbon $fechaRegistro): void
    {
        // 1. Registro de creación en BitacoraAuditoria y AuditLog
        if (Schema::hasTable('audit_logs')) {
            AuditLog::create([
                'usuario_id' => 2, // Registrado por Administrador General
                'autorizado_por_id' => 1,
                'accion' => 'CREAR_USUARIO',
                'modelo' => 'Usuario',
                'registro_id' => $usuario->id,
                'valores_nuevos' => [
                    'nombre' => $usuario->nombre,
                    'email' => $usuario->email,
                    'cedula' => $usuario->cedula,
                    'rol' => $rolNombre,
                ],
                'ip' => '192.168.1.10',
                'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/130.0',
                'created_at' => $fechaRegistro,
            ]);
        }

        if (Schema::hasTable('bitacoras_auditoria')) {
            BitacoraAuditoria::create([
                'usuario_id' => 2,
                'modulo' => 'USUARIOS',
                'modulo_id' => 2,
                'accion' => 'CREAR',
                'tabla' => 'usuarios',
                'registro_id' => $usuario->id,
                'datos_nuevos' => [
                    'nombre' => $usuario->nombre,
                    'email' => $usuario->email,
                    'rol' => $rolNombre,
                ],
                'direccion_ip' => '192.168.1.10',
                'agente_usuario' => 'Mozilla/5.0 (X11; Linux x86_64) Chrome/130.0',
                'created_at' => $fechaRegistro,
                'updated_at' => $fechaRegistro,
            ]);
        }

        // 2. Simulación de actividad periódica del usuario a lo largo de las últimas 4 semanas
        $accionesPorRol = [
            'Cajero' => [
                ['modulo' => 'VENTAS', 'accion' => 'APERTURA_CAJA', 'modelo' => 'Caja'],
                ['modulo' => 'VENTAS', 'accion' => 'COBRO_POS', 'modelo' => 'Factura'],
                ['modulo' => 'VENTAS', 'accion' => 'CIERRE_TURNO', 'modelo' => 'ArqueoCaja'],
            ],
            'Almacenista' => [
                ['modulo' => 'INVENTARIO', 'accion' => 'ENTRADA_STOCK', 'modelo' => 'MovimientoInventario'],
                ['modulo' => 'INVENTARIO', 'accion' => 'TRASLADO_SUCURSAL', 'modelo' => 'InventarioDeposito'],
                ['modulo' => 'INVENTARIO', 'accion' => 'TOMA_FISICA', 'modelo' => 'InventarioDeposito'],
            ],
            'Contador' => [
                ['modulo' => 'CONTABILIDAD', 'accion' => 'ASIENTO_DIARIO', 'modelo' => 'ComprobanteDiario'],
                ['modulo' => 'CONTABILIDAD', 'accion' => 'GENERAR_LIBRO_VENTAS', 'modelo' => 'LibroFiscal'],
                ['modulo' => 'CONTABILIDAD', 'accion' => 'BALANCE_COMPROBACION', 'modelo' => 'CuentaContable'],
            ],
            'Mesonero' => [
                ['modulo' => 'RESTAURANTE', 'accion' => 'ABRIR_MESA', 'modelo' => 'Mesa'],
                ['modulo' => 'RESTAURANTE', 'accion' => 'COMANDAR_PEDIDO', 'modelo' => 'Comanda'],
                ['modulo' => 'RESTAURANTE', 'accion' => 'DIVIDIR_CONSUMO', 'modelo' => 'Comanda'],
            ],
            'Cocinero' => [
                ['modulo' => 'COCINA', 'accion' => 'PRODUCCION_PLATILLO', 'modelo' => 'ProduccionCocina'],
                ['modulo' => 'COCINA', 'accion' => 'CONSUMO_INSUMO', 'modelo' => 'DetalleProduccionCocina'],
                ['modulo' => 'COCINA', 'accion' => 'CONSULTAR_RECETA', 'modelo' => 'ProductoReceta'],
            ],
        ];

        $diasAtras = [28, 21, 14, 7, 2];
        $eventos = $accionesPorRol[$rolNombre] ?? [
            ['modulo' => 'SISTEMA', 'accion' => 'ACCESO_MODULO', 'modelo' => 'Usuario'],
        ];

        foreach ($diasAtras as $dia) {
            $fechaOperacion = Carbon::now()->subDays($dia)->subHours(rand(2, 9));
            $evento = $eventos[array_rand($eventos)];

            if (Schema::hasTable('audit_logs')) {
                AuditLog::create([
                    'usuario_id' => $usuario->id,
                    'autorizado_por_id' => null,
                    'accion' => $evento['accion'],
                    'modelo' => $evento['modelo'],
                    'registro_id' => rand(100, 500),
                    'valores_nuevos' => ['estado' => 'PROCESADO', 'operador' => $usuario->nombre],
                    'ip' => '192.168.1.' . (50 + $usuario->id),
                    'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64) Chrome/130.0',
                    'created_at' => $fechaOperacion,
                ]);
            }

            if (Schema::hasTable('bitacoras_auditoria')) {
                BitacoraAuditoria::create([
                    'usuario_id' => $usuario->id,
                    'modulo' => $evento['modulo'],
                    'modulo_id' => 1,
                    'accion' => $evento['accion'],
                    'tabla' => strtolower($evento['modelo']),
                    'registro_id' => rand(100, 500),
                    'datos_nuevos' => ['usuario' => $usuario->nombre, 'operacion' => $evento['accion']],
                    'direccion_ip' => '192.168.1.' . (50 + $usuario->id),
                    'agente_usuario' => 'Mozilla/5.0 (X11; Linux x86_64) Chrome/130.0',
                    'created_at' => $fechaOperacion,
                    'updated_at' => $fechaOperacion,
                ]);
            }
        }
    }
}
