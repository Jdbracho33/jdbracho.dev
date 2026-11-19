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
        if (Schema::hasTable('tasas_cambio')) {
            // 1. Eliminar restricción única si existe (compatible con MySQL, PostgreSQL y SQLite)
            $indices = collect(Schema::getIndexes('tasas_cambio'))->pluck('name')->toArray();
            
            if (in_array('tasas_cambio_moneda_origen_id_moneda_destino_id_fecha_unique', $indices)) {
                // En MySQL, asegurar que moneda_origen_id tenga un índice propio para no violar la FK 1553 al eliminar el unique
                if (!in_array('tasas_cambio_moneda_origen_id_index', $indices)) {
                    try {
                        Schema::table('tasas_cambio', function (Blueprint $table) {
                            $table->index('moneda_origen_id', 'tasas_cambio_moneda_origen_id_index');
                        });
                    } catch (\Throwable $e) {}
                }

                try {
                    Schema::table('tasas_cambio', function (Blueprint $table) {
                        $table->dropUnique('tasas_cambio_moneda_origen_id_moneda_destino_id_fecha_unique');
                    });
                } catch (\Throwable $e) {}
            }

            // 2. Agregar usuario_id a tasas_cambio para bitácora de quién cargó la tasa
            if (!Schema::hasColumn('tasas_cambio', 'usuario_id')) {
                Schema::table('tasas_cambio', function (Blueprint $table) {
                    $table->foreignId('usuario_id')->nullable()->after('activa')->constrained('usuarios')->nullOnDelete();
                });
            }

            // 3. Agregar índice compuesto para búsquedas rápidas si no existe
            $indicesActualizados = collect(Schema::getIndexes('tasas_cambio'))->pluck('name')->toArray();
            if (!in_array('tasas_origen_destino_activa_idx', $indicesActualizados)) {
                try {
                    Schema::table('tasas_cambio', function (Blueprint $table) {
                        $table->index(['moneda_origen_id', 'moneda_destino_id', 'activa'], 'tasas_origen_destino_activa_idx');
                    });
                } catch (\Throwable $e) {}
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('tasas_cambio')) {
            Schema::table('tasas_cambio', function (Blueprint $table) {
                if (Schema::hasColumn('tasas_cambio', 'usuario_id')) {
                    $table->dropConstrainedForeignId('usuario_id');
                }
            });
        }
    }
};
