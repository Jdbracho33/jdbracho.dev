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
        if (Schema::hasTable('usuarios') && !Schema::hasColumn('usuarios', 'deposito_id')) {
            Schema::table('usuarios', function (Blueprint $table) {
                $table->foreignId('deposito_id')
                    ->nullable()
                    ->after('activo')
                    ->constrained('depositos')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('usuarios') && Schema::hasColumn('usuarios', 'deposito_id')) {
            $isSqlite = DB::getDriverName() === 'sqlite';
            Schema::table('usuarios', function (Blueprint $table) use ($isSqlite) {
                if (!$isSqlite) $table->dropForeign(['deposito_id']);
                $table->dropColumn('deposito_id');
            });
        }
    }
};
