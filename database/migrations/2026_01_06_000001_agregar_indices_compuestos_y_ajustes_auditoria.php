<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('programas') && ! Schema::hasIndex('programas', 'idx_programas_estado_visibilidad')) {
            Schema::table('programas', function (Blueprint $table) {
                $table->index(['estado_id', 'visibilidad_id'], 'idx_programas_estado_visibilidad');
            });
        }

        if (Schema::hasTable('articulos') && ! Schema::hasIndex('articulos', 'idx_articulos_estado_visibilidad_pub')) {
            Schema::table('articulos', function (Blueprint $table) {
                $table->index(['estado_id', 'visibilidad_id', 'publicado_en'], 'idx_articulos_estado_visibilidad_pub');
            });
        }

        if (Schema::hasTable('cursos') && ! Schema::hasIndex('cursos', 'idx_cursos_estado_nivel')) {
            Schema::table('cursos', function (Blueprint $table) {
                $table->index(['estado_id', 'nivel_id'], 'idx_cursos_estado_nivel');
            });
        }

        if (Schema::hasTable('comentarios') && Schema::hasColumn('comentarios', 'estado_comentario_id')) {
            Schema::table('comentarios', function (Blueprint $table) {
                // Seguro por defecto: cualquier comentario insertado sin estado explícito queda Pendiente (1)
                $table->unsignedTinyInteger('estado_comentario_id')->default(1)->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('programas') && Schema::hasIndex('programas', 'idx_programas_estado_visibilidad')) {
            Schema::table('programas', function (Blueprint $table) {
                $table->dropIndex('idx_programas_estado_visibilidad');
            });
        }

        if (Schema::hasTable('articulos') && Schema::hasIndex('articulos', 'idx_articulos_estado_visibilidad_pub')) {
            Schema::table('articulos', function (Blueprint $table) {
                $table->dropIndex('idx_articulos_estado_visibilidad_pub');
            });
        }

        if (Schema::hasTable('cursos') && Schema::hasIndex('cursos', 'idx_cursos_estado_nivel')) {
            Schema::table('cursos', function (Blueprint $table) {
                $table->dropIndex('idx_cursos_estado_nivel');
            });
        }

        if (Schema::hasTable('comentarios') && Schema::hasColumn('comentarios', 'estado_comentario_id')) {
            Schema::table('comentarios', function (Blueprint $table) {
                $table->unsignedTinyInteger('estado_comentario_id')->default(2)->change();
            });
        }
    }
};
