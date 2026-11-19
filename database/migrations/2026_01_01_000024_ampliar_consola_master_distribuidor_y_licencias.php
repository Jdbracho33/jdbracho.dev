<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar las migraciones: Consola Master del Distribuidor de Software,
     * Cupos de Usuarios, Límites Operativos, Fechas de Vencimiento,
     * Llaves Criptográficas y Feature Flags de Módulos por Licencia.
     */
    public function up(): void
    {
        if (Schema::hasTable('configuracion_sistema')) {
            Schema::table('configuracion_sistema', function (Blueprint $table) {
                // 1. Límites y Cupos de Licencia
                if (!Schema::hasColumn('configuracion_sistema', 'limite_usuarios')) {
                    $table->unsignedInteger('limite_usuarios')->default(5)->after('almacenamiento_maximo_mb'); // 0 = ilimitado
                }
                if (!Schema::hasColumn('configuracion_sistema', 'limite_cajas')) {
                    $table->unsignedInteger('limite_cajas')->default(2)->after('limite_usuarios'); // 0 = ilimitado
                }
                if (!Schema::hasColumn('configuracion_sistema', 'limite_sucursales')) {
                    $table->unsignedInteger('limite_sucursales')->default(1)->after('limite_cajas'); // 0 = ilimitado
                }
                if (!Schema::hasColumn('configuracion_sistema', 'limite_facturas_mes')) {
                    $table->unsignedInteger('limite_facturas_mes')->default(0)->after('limite_sucursales'); // 0 = ilimitado
                }

                // 2. Control de Vigencia y Tipo de Plan
                if (!Schema::hasColumn('configuracion_sistema', 'tipo_licencia')) {
                    $table->string('tipo_licencia', 40)->default('PROFESIONAL')->after('limite_facturas_mes'); // DEMO, ESTANDAR, PROFESIONAL, ENTERPRISE, VITALICIA
                }
                if (!Schema::hasColumn('configuracion_sistema', 'fecha_emision_licencia')) {
                    $table->date('fecha_emision_licencia')->nullable()->after('tipo_licencia');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'fecha_vencimiento_licencia')) {
                    $table->date('fecha_vencimiento_licencia')->nullable()->after('fecha_emision_licencia');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'llave_licencia')) {
                    $table->string('llave_licencia', 255)->nullable()->after('fecha_vencimiento_licencia');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'estado_licencia')) {
                    $table->string('estado_licencia', 30)->default('ACTIVA')->after('llave_licencia'); // ACTIVA, POR_VENCER, VENCIDA, SUSPENDIDA
                }

                // 3. Datos del Distribuidor Autorizado (Whitelabel / Master Partner)
                if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_nombre')) {
                    $table->string('distribuidor_nombre', 150)->default('Distribuidor Master Autorizado')->after('estado_licencia');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_rif')) {
                    $table->string('distribuidor_rif', 30)->nullable()->after('distribuidor_nombre');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_telefono')) {
                    $table->string('distribuidor_telefono', 60)->nullable()->after('distribuidor_rif');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_email')) {
                    $table->string('distribuidor_email', 100)->nullable()->after('distribuidor_telefono');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_whatsapp')) {
                    $table->string('distribuidor_whatsapp', 60)->nullable()->after('distribuidor_email');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_web')) {
                    $table->string('distribuidor_web', 150)->nullable()->after('distribuidor_whatsapp');
                }

                // 4. Feature Flags: Módulos Habilitados en la Licencia
                if (!Schema::hasColumn('configuracion_sistema', 'modulo_pos_activo')) {
                    $table->boolean('modulo_pos_activo')->default(true)->after('distribuidor_web');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'modulo_facturacion_fiscal_activo')) {
                    $table->boolean('modulo_facturacion_fiscal_activo')->default(true)->after('modulo_pos_activo');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'modulo_inventario_activo')) {
                    $table->boolean('modulo_inventario_activo')->default(true)->after('modulo_facturacion_fiscal_activo');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'modulo_contabilidad_activo')) {
                    $table->boolean('modulo_contabilidad_activo')->default(true)->after('modulo_inventario_activo');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'modulo_nomina_activo')) {
                    $table->boolean('modulo_nomina_activo')->default(true)->after('modulo_contabilidad_activo');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'modulo_bancos_activo')) {
                    $table->boolean('modulo_bancos_activo')->default(true)->after('modulo_nomina_activo');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'modulo_credito_activo')) {
                    $table->boolean('modulo_credito_activo')->default(true)->after('modulo_bancos_activo');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'modulo_boletos_activo')) {
                    $table->boolean('modulo_boletos_activo')->default(true)->after('modulo_credito_activo');
                }
            });
        }
    }

    /**
     * Revertir las migraciones.
     */
    public function down(): void
    {
        if (Schema::hasTable('configuracion_sistema')) {
            Schema::table('configuracion_sistema', function (Blueprint $table) {
                $columnas = [
                    'limite_usuarios',
                    'limite_cajas',
                    'limite_sucursales',
                    'limite_facturas_mes',
                    'tipo_licencia',
                    'fecha_emision_licencia',
                    'fecha_vencimiento_licencia',
                    'llave_licencia',
                    'estado_licencia',
                    'distribuidor_nombre',
                    'distribuidor_rif',
                    'distribuidor_telefono',
                    'distribuidor_email',
                    'distribuidor_whatsapp',
                    'distribuidor_web',
                    'modulo_pos_activo',
                    'modulo_facturacion_fiscal_activo',
                    'modulo_inventario_activo',
                    'modulo_contabilidad_activo',
                    'modulo_nomina_activo',
                    'modulo_bancos_activo',
                    'modulo_credito_activo',
                    'modulo_boletos_activo',
                ];

                foreach ($columnas as $col) {
                    if (Schema::hasColumn('configuracion_sistema', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
