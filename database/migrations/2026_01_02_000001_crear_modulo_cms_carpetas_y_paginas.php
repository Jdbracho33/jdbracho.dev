<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('carpetas')) {
            Schema::create('carpetas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('carpeta_padre_id')
                    ->nullable()
                    ->constrained('carpetas')
                    ->restrictOnDelete();
                $table->string('nombre', 120);
                $table->string('slug', 120);
                $table->string('ruta_completa', 255)->unique();
                $table->text('descripcion')->nullable();
                $table->string('icono', 50)->nullable();
                $table->string('color', 30)->default('indigo');
                $table->unsignedInteger('orden')->default(0);
                $table->unsignedTinyInteger('visibilidad_id')->default(1);
                $table->boolean('mostrar_en_menu')->default(false);
                $table->boolean('mostrar_en_portada')->default(false);
                $table->boolean('activa')->default(true);
                $table->foreignId('usuario_id')
                    ->nullable()
                    ->constrained('usuarios')
                    ->nullOnDelete();
                $table->timestamps();

                $table->unique(['carpeta_padre_id', 'slug'], 'uniq_carpetas_padre_slug');
                $table->index(['carpeta_padre_id', 'orden'], 'idx_carpetas_padre_orden');
                $table->index(['activa', 'mostrar_en_menu', 'orden'], 'idx_carpetas_menu');
                $table->index(['activa', 'mostrar_en_portada', 'orden'], 'idx_carpetas_portada');
                $table->index(['visibilidad_id', 'activa'], 'idx_carpetas_visibilidad');
            });
        }

        if (! Schema::hasTable('paginas')) {
            Schema::create('paginas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('carpeta_id')
                    ->nullable()
                    ->constrained('carpetas')
                    ->restrictOnDelete();
                $table->string('titulo', 180);
                $table->string('slug', 140);
                $table->string('ruta_completa', 255)->unique();
                $table->text('extracto')->nullable();
                $table->string('imagen_portada', 255)->nullable();
                $table->unsignedTinyInteger('estado_id')->default(1);
                $table->unsignedTinyInteger('visibilidad_id')->default(1);
                $table->string('plantilla', 40)->default('estandar');
                $table->boolean('mostrar_en_menu')->default(false);
                $table->boolean('es_pagina_inicio')->default(false);
                $table->unsignedInteger('orden')->default(0);
                $table->string('seo_titulo', 160)->nullable();
                $table->string('seo_descripcion', 300)->nullable();
                $table->unsignedBigInteger('vistas')->default(0);
                $table->timestamp('publicado_en')->nullable();
                $table->foreignId('usuario_id')
                    ->nullable()
                    ->constrained('usuarios')
                    ->nullOnDelete();
                $table->timestamps();

                $table->index(['carpeta_id', 'orden'], 'idx_paginas_carpeta_orden');
                $table->index(['estado_id', 'visibilidad_id', 'publicado_en'], 'idx_paginas_estado_visibilidad_pub');
                $table->index(['es_pagina_inicio', 'estado_id'], 'idx_paginas_inicio_estado');
            });
        }

        if (! Schema::hasTable('bloques_pagina')) {
            Schema::create('bloques_pagina', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pagina_id')
                    ->constrained('paginas')
                    ->cascadeOnDelete();
                $table->unsignedTinyInteger('tipo_bloque_id');
                $table->string('titulo', 180)->nullable();
                $table->json('contenido_json');
                $table->unsignedInteger('orden')->default(0);
                $table->boolean('visible')->default(true);
                $table->timestamps();

                $table->index(['pagina_id', 'visible', 'orden'], 'idx_bloques_pagina_orden');
            });
        }

        if (! Schema::hasTable('archivos_media')) {
            Schema::create('archivos_media', function (Blueprint $table) {
                $table->id();
                $table->foreignId('carpeta_id')
                    ->nullable()
                    ->constrained('carpetas')
                    ->nullOnDelete();
                $table->string('nombre_original', 200);
                $table->string('nombre_archivo', 255);
                $table->string('ruta', 255);
                $table->string('disco', 30)->default('public');
                $table->string('tipo_mime', 120);
                $table->unsignedBigInteger('tamano_bytes')->default(0);
                $table->string('alt_texto', 200)->nullable();
                $table->foreignId('usuario_id')
                    ->nullable()
                    ->constrained('usuarios')
                    ->nullOnDelete();
                $table->timestamps();

                $table->index(['carpeta_id', 'created_at'], 'idx_media_carpeta_creado');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('archivos_media');
        Schema::dropIfExists('bloques_pagina');
        Schema::dropIfExists('paginas');
        Schema::dropIfExists('carpetas');
    }
};
