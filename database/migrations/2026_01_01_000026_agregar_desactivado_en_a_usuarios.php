<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agregar columna desactivado_en a la tabla usuarios
     * para controlar el período mínimo de congelamiento/enfriamiento de 10 días
     * antes de permitir reactivar una cuenta en licencias por usuarios activos.
     */
    public function up(): void
    {
        if (Schema::hasTable('usuarios')) {
            Schema::table('usuarios', function (Blueprint $table) {
                if (!Schema::hasColumn('usuarios', 'desactivado_en')) {
                    $table->timestamp('desactivado_en')->nullable()->after('activo');
                }
            });
        }
    }

    /**
     * Revertir la migración.
     */
    public function down(): void
    {
        if (Schema::hasTable('usuarios')) {
            Schema::table('usuarios', function (Blueprint $table) {
                if (Schema::hasColumn('usuarios', 'desactivado_en')) {
                    $table->dropColumn('desactivado_en');
                }
            });
        }
    }
};
