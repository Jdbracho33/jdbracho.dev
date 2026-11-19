<?php

namespace Database\Seeders;

use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder al estilo Coderfree para Usuarios, Roles y Permisos.
 * Implementa de manera OBLIGATORIA el usuario maestro:
 * Correo: Usuario0@usuario0.com / Password: Usuario0 / Rol: Administrador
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

        // Asignación estricta por Roles bajo el Principio de Mínimo Privilegio:
        // 1. Super Administrador: Posee todos los permisos de forma absoluta
        $rolSuperAdmin->permisos()->sync($todosLosPermisosIds);

        // 2. Administrador: Gestión comercial y operativa amplia, pero sin permisos técnicos exclusivos
        $permisosAdmin = array_values(array_filter($permisosPorClave, function ($clave) {
            return !in_array($clave, ['periodos.reabrir', 'sistema.arquitectura', 'sistema.respaldos_tecnicos', 'auditoria.purgar'], true);
        }, ARRAY_FILTER_USE_KEY));
        $rolAdmin->permisos()->sync($permisosAdmin);

        // 3. Cajero: caja.abrir, caja.cerrar, ventas.crear, ventas.cobrar, clientes.crear, consultas básicas
        $permisosCajero = array_values(array_filter([
            $permisosPorClave['caja.abrir'] ?? null,
            $permisosPorClave['caja.cerrar'] ?? null,
            $permisosPorClave['ventas.crear'] ?? null,
            $permisosPorClave['ventas.cobrar'] ?? null,
            $permisosPorClave['clientes.crear'] ?? null,
            $permisosPorClave['ventas.revisar'] ?? null,
            $permisosPorClave['productos.revisar'] ?? null,
            $permisosPorClave['monedas.revisar'] ?? null,
        ]));
        $rolCajero->permisos()->sync($permisosCajero);

        // 4. Almacenista: compras.crear, inventario.ajustar, inventario.trasladar, inventario.conteo, productos.gestionar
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

        // 5. Contador: contabilidad.plan_cuentas, contabilidad.asientos, contabilidad.libros_seniat, contabilidad.estados_financieros, contabilidad.cerrar_periodo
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

        // 6. Mesonero: restaurante.mesas, restaurante.comandar, restaurante.dividir_cuenta
        $permisosMesonero = array_values(array_filter([
            $permisosPorClave['restaurante.mesas'] ?? null,
            $permisosPorClave['restaurante.comandar'] ?? null,
            $permisosPorClave['restaurante.dividir_cuenta'] ?? null,
            $permisosPorClave['productos.revisar'] ?? null,
        ]));
        $rolMesonero->permisos()->sync($permisosMesonero);

        // 3. CREACIÓN DEL USUARIO SUPER ADMINISTRADOR (Usuario0 - ACCESO SECRETO)
        $usuarioSuperAdmin = Usuario::firstOrCreate(
            ['email' => 'Usuario0@usuario0.com'],
            [
                'nombre' => 'Usuario0 (Super Administrador)',
                'password' => Hash::make('Usuario0'),
                'pin_autorizacion' => Hash::make('1234'),
                'activo' => true,
                'email_verificado_en' => now(),
            ]
        );
        $usuarioSuperAdmin->roles()->sync([$rolSuperAdmin->id]);

        // 4. CREACIÓN DEL USUARIO ADMINISTRADOR GENERAL DEL NEGOCIO
        $usuarioAdmin = Usuario::firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'nombre' => 'Administrador General',
                'password' => Hash::make('admin123'),
                'pin_autorizacion' => Hash::make('1234'),
                'activo' => true,
                'email_verificado_en' => now(),
            ]
        );
        $usuarioAdmin->roles()->syncWithoutDetaching([$rolAdmin->id]);

        // 5. Inicializar Configuración Maestra del Sistema
        \App\Models\ConfiguracionSistema::obtener();

        // 6. Usuarios de prueba adicionales para demostración de perfiles
        $usuarioCajero = Usuario::firstOrCreate(
            ['email' => 'cajero@empresa.com'],
            [
                'nombre' => 'Carlos Cajero Principal',
                'password' => Hash::make('12345678'),
                'activo' => true,
            ]
        );
        $usuarioCajero->roles()->syncWithoutDetaching([$rolCajero->id]);

        $usuarioContador = Usuario::firstOrCreate(
            ['email' => 'contador@empresa.com'],
            [
                'nombre' => 'Lic. María Contadora',
                'password' => Hash::make('12345678'),
                'activo' => true,
            ]
        );
        $usuarioContador->roles()->syncWithoutDetaching([$rolContador->id]);

        $usuarioAlmacen = Usuario::firstOrCreate(
            ['email' => 'almacen@empresa.com'],
            [
                'nombre' => 'Pedro Almacenista Central',
                'password' => Hash::make('12345678'),
                'activo' => true,
            ]
        );
        $usuarioAlmacen->roles()->syncWithoutDetaching([$rolAlmacen->id]);

        $usuarioMesonero = Usuario::firstOrCreate(
            ['email' => 'mesonero@empresa.com'],
            [
                'nombre' => 'Andrés Mesonero Principal',
                'password' => Hash::make('12345678'),
                'pin_autorizacion' => Hash::make('4321'),
                'activo' => true,
            ]
        );
        $usuarioMesonero->roles()->syncWithoutDetaching([$rolMesonero->id]);
    }
}
