<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('evaluaciones_modulo')) {
            return;
        }

        // Asegurar índice no único en modulo_curso_id antes de eliminar la restricción unique (requerido por MySQL para la FK)
        $indices = Schema::getIndexes('evaluaciones_modulo');
        $tieneIndiceNormal = false;
        $uniqueADropear = [];

        foreach ($indices as $idx) {
            $cols = $idx['columns'] ?? [];
            $esUnico = (bool) ($idx['unique'] ?? false);
            $esPrimaria = (bool) ($idx['primary'] ?? false);
            if ($cols === ['modulo_curso_id']) {
                if ($esUnico && ! $esPrimaria) {
                    $uniqueADropear[] = (string) $idx['name'];
                } elseif (! $esUnico) {
                    $tieneIndiceNormal = true;
                }
            }
        }

        Schema::table('evaluaciones_modulo', function (Blueprint $table) use ($tieneIndiceNormal, $uniqueADropear): void {
            if (! $tieneIndiceNormal) {
                $table->index('modulo_curso_id', 'idx_eval_modulo_curso_id');
            }
            foreach ($uniqueADropear as $nombreUnique) {
                $table->dropUnique($nombreUnique);
            }
            if (! Schema::hasColumn('evaluaciones_modulo', 'orden')) {
                $table->unsignedSmallInteger('orden')->default(1)->after('activa');
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('evaluaciones_modulo') && Schema::hasColumn('evaluaciones_modulo', 'orden')) {
            Schema::table('evaluaciones_modulo', function (Blueprint $table): void {
                $table->dropColumn('orden');
            });
        }
    }
};
