<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('configuracion_sistema')) {
            Schema::table('configuracion_sistema', function (Blueprint $table) {
                if (!Schema::hasColumn('configuracion_sistema', 'modo_tasa_cambio')) {
                    $table->string('modo_tasa_cambio', 20)->default('manual')->after('telefono_soporte_licencia');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'api_tasa_proveedor')) {
                    $table->string('api_tasa_proveedor', 50)->default('dolarapi')->after('modo_tasa_cambio');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'auto_actualizar_tasa')) {
                    $table->boolean('auto_actualizar_tasa')->default(false)->after('api_tasa_proveedor');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'ultima_sincronizacion_tasa')) {
                    $table->timestamp('ultima_sincronizacion_tasa')->nullable()->after('auto_actualizar_tasa');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('configuracion_sistema')) {
            Schema::table('configuracion_sistema', function (Blueprint $table) {
                $columnas = [
                    'modo_tasa_cambio',
                    'api_tasa_proveedor',
                    'auto_actualizar_tasa',
                    'ultima_sincronizacion_tasa',
                ];
                foreach ($columnas as $columna) {
                    if (Schema::hasColumn('configuracion_sistema', $columna)) {
                        $table->dropColumn($columna);
                    }
                }
            });
        }
    }
};
