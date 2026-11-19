<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ampliar la columna accion de bitacoras_auditoria a 60 caracteres
     * para permitir nombres de acciones empresariales descriptivos.
     */
    public function up(): void
    {
        if (Schema::hasTable('bitacoras_auditoria')) {
            Schema::table('bitacoras_auditoria', function (Blueprint $table) {
                $table->string('accion', 60)->change();
            });
        }
    }

    /**
     * Revertir la migración.
     */
    public function down(): void
    {
        if (Schema::hasTable('bitacoras_auditoria')) {
            Schema::table('bitacoras_auditoria', function (Blueprint $table) {
                $table->string('accion', 30)->change();
            });
        }
    }
};
