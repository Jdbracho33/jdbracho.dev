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
        if (Schema::hasTable('depositos')) {
            Schema::table('depositos', function (Blueprint $table) {
                if (!Schema::hasColumn('depositos', 'telefono')) {
                    $table->string('telefono', 50)->nullable()->after('ubicacion');
                }
                if (!Schema::hasColumn('depositos', 'direccion')) {
                    $table->text('direccion')->nullable()->after('telefono');
                }
                if (!Schema::hasColumn('depositos', 'ciudad')) {
                    $table->string('ciudad', 100)->nullable()->after('direccion');
                }
                if (!Schema::hasColumn('depositos', 'es_sucursal')) {
                    $table->boolean('es_sucursal')->default(true)->after('es_principal');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('depositos')) {
            Schema::table('depositos', function (Blueprint $table) {
                $columnas = [];
                if (Schema::hasColumn('depositos', 'telefono')) $columnas[] = 'telefono';
                if (Schema::hasColumn('depositos', 'direccion')) $columnas[] = 'direccion';
                if (Schema::hasColumn('depositos', 'ciudad')) $columnas[] = 'ciudad';
                if (Schema::hasColumn('depositos', 'es_sucursal')) $columnas[] = 'es_sucursal';
                if (!empty($columnas)) {
                    $table->dropColumn($columnas);
                }
            });
        }
    }
};
