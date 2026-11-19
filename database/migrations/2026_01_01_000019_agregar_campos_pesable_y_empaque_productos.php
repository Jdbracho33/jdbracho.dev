<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('unidades_medida')) {
            Schema::table('unidades_medida', function (Blueprint $table) {
                if (!Schema::hasColumn('unidades_medida', 'es_pesable')) {
                    $table->boolean('es_pesable')->default(false)->after('es_unidad_base');
                }
            });

            // Marcar KG y unidades de peso existentes como pesables
            try {
                DB::table('unidades_medida')
                    ->whereIn('abreviatura', ['KG', 'KGS', 'GR', 'G', 'LB'])
                    ->orWhere('nombre', 'like', '%kilo%')
                    ->orWhere('nombre', 'like', '%gramo%')
                    ->orWhere('nombre', 'like', '%peso%')
                    ->update(['es_pesable' => true]);
            } catch (\Throwable $e) {
                // Silencioso
            }
        }

        if (Schema::hasTable('productos')) {
            Schema::table('productos', function (Blueprint $table) {
                if (!Schema::hasColumn('productos', 'es_pesable')) {
                    $table->boolean('es_pesable')->default(false)->after('alicuota_iva');
                }
                if (!Schema::hasColumn('productos', 'unidades_por_caja')) {
                    $table->decimal('unidades_por_caja', 12, 4)->default(1.0000)->after('es_pesable');
                }
            });

            // Marcar como pesables los productos cuya unidad sea de peso
            try {
                $idsPesables = DB::table('unidades_medida')->where('es_pesable', true)->pluck('id');
                if ($idsPesables->isNotEmpty()) {
                    DB::table('productos')
                        ->whereIn('unidad_medida_id', $idsPesables)
                        ->update(['es_pesable' => true]);
                }
            } catch (\Throwable $e) {
                // Silencioso
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('productos')) {
            Schema::table('productos', function (Blueprint $table) {
                if (Schema::hasColumn('productos', 'unidades_por_caja')) {
                    $table->dropColumn('unidades_por_caja');
                }
                if (Schema::hasColumn('productos', 'es_pesable')) {
                    $table->dropColumn('es_pesable');
                }
            });
        }

        if (Schema::hasTable('unidades_medida')) {
            Schema::table('unidades_medida', function (Blueprint $table) {
                if (Schema::hasColumn('unidades_medida', 'es_pesable')) {
                    $table->dropColumn('es_pesable');
                }
            });
        }
    }
};
