<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Agregar usuario_id a la tabla cajas para vincular el cajero/usuario asignado a cada terminal.
     */
    public function up(): void
    {
        if (Schema::hasTable('cajas')) {
            Schema::table('cajas', function (Blueprint $table) {
                if (!Schema::hasColumn('cajas', 'usuario_id')) {
                    $table->foreignId('usuario_id')->nullable()->after('deposito_id')->constrained('usuarios')->nullOnDelete();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('cajas')) {
            $isSqlite = DB::getDriverName() === 'sqlite';
            Schema::table('cajas', function (Blueprint $table) use ($isSqlite) {
                if (Schema::hasColumn('cajas', 'usuario_id')) {
                    if (!$isSqlite) $table->dropForeign(['usuario_id']);
                    $table->dropColumn('usuario_id');
                }
            });
        }
    }
};
