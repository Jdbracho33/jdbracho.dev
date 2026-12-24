<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lecciones')) {
            return;
        }

        Schema::table('lecciones', function (Blueprint $table) {
            if (! Schema::hasColumn('lecciones', 'tipo_contenido_id')) {
                $table->unsignedTinyInteger('tipo_contenido_id')
                    ->default(1)
                    ->after('resumen')
                    ->index('idx_lecciones_tipo_contenido');
            }

            if (! Schema::hasColumn('lecciones', 'ruta_imagen')) {
                $table->string('ruta_imagen', 255)
                    ->nullable()
                    ->after('url_video');
            }

            if (! Schema::hasColumn('lecciones', 'ruta_video')) {
                $table->string('ruta_video', 255)
                    ->nullable()
                    ->after('ruta_imagen');
            }

            if (! Schema::hasColumn('lecciones', 'etapas_json')) {
                $table->json('etapas_json')
                    ->nullable()
                    ->after('recursos_json');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('lecciones')) {
            return;
        }

        Schema::table('lecciones', function (Blueprint $table) {
            if (Schema::hasColumn('lecciones', 'tipo_contenido_id')) {
                $table->dropIndex('idx_lecciones_tipo_contenido');
                $table->dropColumn('tipo_contenido_id');
            }
            if (Schema::hasColumn('lecciones', 'ruta_imagen')) {
                $table->dropColumn('ruta_imagen');
            }
            if (Schema::hasColumn('lecciones', 'ruta_video')) {
                $table->dropColumn('ruta_video');
            }
            if (Schema::hasColumn('lecciones', 'etapas_json')) {
                $table->dropColumn('etapas_json');
            }
        });
    }
};
