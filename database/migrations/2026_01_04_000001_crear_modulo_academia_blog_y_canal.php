<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categorias_contenido')) {
            Schema::create('categorias_contenido', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 100);
                $table->string('slug', 120)->unique();
                $table->string('tipo', 30)->default('general')->index();
                $table->string('descripcion', 260)->nullable();
                $table->string('color', 30)->default('indigo');
                $table->unsignedInteger('orden')->default(0);
                $table->boolean('activa')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('rutas_aprendizaje')) {
            Schema::create('rutas_aprendizaje', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 160);
                $table->string('slug', 160)->unique();
                $table->text('descripcion')->nullable();
                $table->unsignedTinyInteger('nivel_id')->default(1);
                $table->unsignedTinyInteger('estado_id')->default(1);
                $table->boolean('destacada')->default(false);
                $table->unsignedInteger('orden')->default(0);
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->timestamps();

                $table->index(['estado_id', 'orden'], 'idx_rutas_estado_orden');
            });
        }

        if (! Schema::hasTable('cursos')) {
            Schema::create('cursos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('categoria_id')->nullable()->constrained('categorias_contenido')->nullOnDelete();
                $table->string('titulo', 180);
                $table->string('slug', 160)->unique();
                $table->string('subtitulo', 260)->nullable();
                $table->longText('descripcion_markdown')->nullable();
                $table->string('imagen_portada', 255)->nullable();
                $table->unsignedTinyInteger('nivel_id')->default(1);
                $table->unsignedTinyInteger('tipo_acceso_id')->default(1);
                $table->unsignedTinyInteger('estado_id')->default(1);
                $table->decimal('precio_usd', 12, 2)->default(0);
                $table->unsignedInteger('duracion_estimada_min')->default(0);
                $table->boolean('destacado')->default(false);
                $table->timestamp('publicado_en')->nullable();
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->timestamps();

                $table->index(['estado_id', 'destacado', 'publicado_en'], 'idx_cursos_estado_destacado');
                $table->index(['categoria_id', 'estado_id'], 'idx_cursos_categoria_estado');
            });
        }

        if (! Schema::hasTable('curso_ruta')) {
            Schema::create('curso_ruta', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ruta_aprendizaje_id')->constrained('rutas_aprendizaje')->cascadeOnDelete();
                $table->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
                $table->unsignedInteger('orden')->default(0);
                $table->timestamps();

                $table->unique(['ruta_aprendizaje_id', 'curso_id'], 'uniq_curso_ruta');
            });
        }

        if (! Schema::hasTable('modulos_curso')) {
            Schema::create('modulos_curso', function (Blueprint $table) {
                $table->id();
                $table->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
                $table->string('titulo', 180);
                $table->string('descripcion', 320)->nullable();
                $table->unsignedInteger('orden')->default(0);
                $table->timestamps();

                $table->index(['curso_id', 'orden'], 'idx_modulos_curso_orden');
            });
        }

        if (! Schema::hasTable('lecciones')) {
            Schema::create('lecciones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('modulo_curso_id')->constrained('modulos_curso')->cascadeOnDelete();
                $table->string('titulo', 180);
                $table->string('slug', 160);
                $table->string('resumen', 300)->nullable();
                $table->longText('contenido_markdown')->nullable();
                $table->string('url_video', 255)->nullable();
                $table->json('recursos_json')->nullable();
                $table->unsignedSmallInteger('duracion_minutos')->default(10);
                $table->boolean('es_gratuita')->default(false);
                $table->unsignedInteger('orden')->default(0);
                $table->boolean('publicada')->default(true);
                $table->timestamps();

                $table->unique(['modulo_curso_id', 'slug'], 'uniq_leccion_modulo_slug');
                $table->index(['modulo_curso_id', 'orden'], 'idx_lecciones_modulo_orden');
            });
        }

        if (! Schema::hasTable('inscripciones_curso')) {
            Schema::create('inscripciones_curso', function (Blueprint $table) {
                $table->id();
                $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
                $table->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
                $table->unsignedTinyInteger('progreso_porcentaje')->default(0);
                $table->timestamp('completado_en')->nullable();
                $table->timestamps();

                $table->unique(['usuario_id', 'curso_id'], 'uniq_inscripcion_usuario_curso');
            });
        }

        if (! Schema::hasTable('progreso_lecciones')) {
            Schema::create('progreso_lecciones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('inscripcion_curso_id')->constrained('inscripciones_curso')->cascadeOnDelete();
                $table->foreignId('leccion_id')->constrained('lecciones')->cascadeOnDelete();
                $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
                $table->boolean('completada')->default(true);
                $table->timestamp('completada_en')->nullable();
                $table->timestamps();

                $table->unique(['usuario_id', 'leccion_id'], 'uniq_progreso_usuario_leccion');
            });
        }

        if (! Schema::hasTable('certificados')) {
            Schema::create('certificados', function (Blueprint $table) {
                $table->id();
                $table->uuid('codigo_verificacion')->unique();
                $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
                $table->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
                $table->timestamp('emitido_en');
                $table->timestamps();

                $table->unique(['usuario_id', 'curso_id'], 'uniq_certificado_usuario_curso');
            });
        }

        if (! Schema::hasTable('articulos')) {
            Schema::create('articulos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('categoria_id')->nullable()->constrained('categorias_contenido')->nullOnDelete();
                $table->string('titulo', 200);
                $table->string('slug', 180)->unique();
                $table->string('extracto', 360);
                $table->longText('contenido_markdown');
                $table->string('imagen_portada', 255)->nullable();
                $table->unsignedTinyInteger('estado_id')->default(1);
                $table->unsignedTinyInteger('visibilidad_id')->default(1);
                $table->unsignedSmallInteger('tiempo_lectura_min')->default(3);
                $table->unsignedBigInteger('vistas')->default(0);
                $table->boolean('destacado')->default(false);
                $table->string('seo_titulo', 160)->nullable();
                $table->string('seo_descripcion', 300)->nullable();
                $table->timestamp('publicado_en')->nullable();
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->timestamps();

                $table->index(['estado_id', 'publicado_en'], 'idx_articulos_estado_pub');
                $table->index(['categoria_id', 'estado_id'], 'idx_articulos_categoria_estado');
            });
        }

        if (! Schema::hasTable('etiquetas')) {
            Schema::create('etiquetas', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 80);
                $table->string('slug', 100)->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('articulo_etiqueta')) {
            Schema::create('articulo_etiqueta', function (Blueprint $table) {
                $table->id();
                $table->foreignId('articulo_id')->constrained('articulos')->cascadeOnDelete();
                $table->foreignId('etiqueta_id')->constrained('etiquetas')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['articulo_id', 'etiqueta_id'], 'uniq_articulo_etiqueta');
            });
        }

        if (! Schema::hasTable('comentarios')) {
            Schema::create('comentarios', function (Blueprint $table) {
                $table->id();
                $table->morphs('comentable');
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->string('autor_nombre', 120);
                $table->string('autor_correo', 150)->nullable();
                $table->text('contenido');
                $table->unsignedTinyInteger('estado_comentario_id')->default(2);
                $table->timestamps();

                $table->index(['comentable_type', 'comentable_id', 'estado_comentario_id'], 'idx_comentarios_polimorfico');
            });
        }

        if (! Schema::hasTable('publicaciones_canal')) {
            Schema::create('publicaciones_canal', function (Blueprint $table) {
                $table->id();
                $table->string('titulo', 190);
                $table->string('slug', 180)->unique();
                $table->unsignedTinyInteger('tipo_publicacion_id')->default(1);
                $table->string('resumen', 340);
                $table->longText('contenido_markdown')->nullable();
                $table->string('url_video', 255)->nullable();
                $table->string('url_recurso', 255)->nullable();
                $table->string('imagen_portada', 255)->nullable();
                $table->string('duracion_texto', 25)->nullable();
                $table->unsignedTinyInteger('estado_id')->default(1);
                $table->boolean('destacada')->default(false);
                $table->timestamp('publicado_en')->nullable();
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->timestamps();

                $table->index(['estado_id', 'tipo_publicacion_id', 'publicado_en'], 'idx_canal_estado_tipo_pub');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('publicaciones_canal');
        Schema::dropIfExists('comentarios');
        Schema::dropIfExists('articulo_etiqueta');
        Schema::dropIfExists('etiquetas');
        Schema::dropIfExists('articulos');
        Schema::dropIfExists('certificados');
        Schema::dropIfExists('progreso_lecciones');
        Schema::dropIfExists('inscripciones_curso');
        Schema::dropIfExists('lecciones');
        Schema::dropIfExists('modulos_curso');
        Schema::dropIfExists('curso_ruta');
        Schema::dropIfExists('cursos');
        Schema::dropIfExists('rutas_aprendizaje');
        Schema::dropIfExists('categorias_contenido');
    }
};
