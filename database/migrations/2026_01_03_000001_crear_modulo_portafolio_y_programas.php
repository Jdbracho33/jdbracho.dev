<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('proyectos_portafolio')) {
            Schema::create('proyectos_portafolio', function (Blueprint $table) {
                $table->id();
                $table->string('titulo', 180);
                $table->string('slug', 160)->unique();
                $table->string('cliente', 140)->nullable();
                $table->string('categoria', 80)->default('Desarrollo Web');
                $table->string('resumen', 320);
                $table->longText('descripcion_markdown')->nullable();
                $table->string('imagen_portada', 255)->nullable();
                $table->json('galeria_json')->nullable();
                $table->json('tecnologias_json')->nullable();
                $table->string('url_demo', 255)->nullable();
                $table->string('url_repositorio', 255)->nullable();
                $table->unsignedTinyInteger('estado_id')->default(1);
                $table->boolean('destacado')->default(false);
                $table->unsignedInteger('orden')->default(0);
                $table->timestamp('publicado_en')->nullable();
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->timestamps();

                $table->index(['estado_id', 'destacado', 'orden'], 'idx_proyectos_estado_destacado');
                $table->index(['categoria', 'estado_id'], 'idx_proyectos_categoria_estado');
            });
        }

        if (! Schema::hasTable('servicios_agencia')) {
            Schema::create('servicios_agencia', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 150);
                $table->string('slug', 150)->unique();
                $table->string('descripcion_corta', 300);
                $table->text('descripcion_markdown')->nullable();
                $table->string('icono', 40)->nullable();
                $table->decimal('precio_desde_usd', 12, 2)->nullable();
                $table->string('periodo_facturacion', 40)->nullable();
                $table->json('caracteristicas_json')->nullable();
                $table->boolean('destacado')->default(false);
                $table->boolean('activo')->default(true);
                $table->unsignedInteger('orden')->default(0);
                $table->timestamps();

                $table->index(['activo', 'destacado', 'orden'], 'idx_servicios_activo_orden');
            });
        }

        if (! Schema::hasTable('programas')) {
            Schema::create('programas', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 160);
                $table->string('slug', 160)->unique();
                $table->string('resumen', 320);
                $table->longText('descripcion_markdown')->nullable();
                $table->string('imagen_portada', 255)->nullable();
                $table->string('categoria', 80)->default('Empresarial');
                $table->json('plataformas_json')->nullable();
                $table->text('requisitos_sistema')->nullable();
                $table->unsignedTinyInteger('tipo_acceso_id')->default(1);
                $table->unsignedTinyInteger('visibilidad_id')->default(1);
                $table->unsignedTinyInteger('estado_id')->default(1);
                $table->decimal('precio_usd', 12, 2)->default(0);
                $table->boolean('es_producto_estrella')->default(false);
                $table->boolean('destacado')->default(false);
                $table->unsignedBigInteger('descargas_totales')->default(0);
                $table->unsignedInteger('orden')->default(0);
                $table->timestamp('publicado_en')->nullable();
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->timestamps();

                $table->index(['estado_id', 'es_producto_estrella'], 'idx_programas_estrella');
                $table->index(['estado_id', 'destacado', 'orden'], 'idx_programas_destacado_orden');
                $table->index(['tipo_acceso_id', 'estado_id'], 'idx_programas_acceso_estado');
            });
        }

        if (! Schema::hasTable('versiones_programa')) {
            Schema::create('versiones_programa', function (Blueprint $table) {
                $table->id();
                $table->foreignId('programa_id')->constrained('programas')->cascadeOnDelete();
                $table->string('numero_version', 40);
                $table->string('titulo_lanzamiento', 160)->nullable();
                $table->text('changelog')->nullable();
                $table->string('ruta_archivo_local', 255)->nullable();
                $table->string('nombre_archivo_descarga', 200)->nullable();
                $table->string('url_externa', 255)->nullable();
                $table->unsignedBigInteger('tamano_bytes')->default(0);
                $table->string('hash_sha256', 64)->nullable();
                $table->boolean('es_actual')->default(false);
                $table->unsignedBigInteger('descargas')->default(0);
                $table->timestamp('publicado_en')->nullable();
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->timestamps();

                $table->unique(['programa_id', 'numero_version'], 'uniq_programa_version');
                $table->index(['programa_id', 'es_actual'], 'idx_versiones_programa_actual');
            });
        }

        if (! Schema::hasTable('descargas_programa')) {
            Schema::create('descargas_programa', function (Blueprint $table) {
                $table->id();
                $table->foreignId('programa_id')->constrained('programas')->cascadeOnDelete();
                $table->foreignId('version_programa_id')->constrained('versiones_programa')->cascadeOnDelete();
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->string('direccion_ip', 45)->nullable();
                $table->string('agente_usuario', 300)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['programa_id', 'created_at'], 'idx_descargas_programa_fecha');
                $table->index(['version_programa_id', 'created_at'], 'idx_descargas_version_fecha');
            });
        }

        if (! Schema::hasTable('solicitudes_licencia')) {
            Schema::create('solicitudes_licencia', function (Blueprint $table) {
                $table->id();
                $table->foreignId('programa_id')->constrained('programas')->restrictOnDelete();
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->string('nombre', 120);
                $table->string('empresa', 140)->nullable();
                $table->string('rif', 30)->nullable();
                $table->string('correo', 150);
                $table->string('whatsapp', 35);
                $table->string('plan_solicitado', 80);
                $table->text('mensaje')->nullable();
                $table->unsignedTinyInteger('estado_solicitud_id')->default(1);
                $table->text('notas_internas')->nullable();
                $table->timestamps();

                $table->index(['estado_solicitud_id', 'created_at'], 'idx_solicitudes_estado_fecha');
                $table->index(['programa_id', 'estado_solicitud_id'], 'idx_solicitudes_programa_estado');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_licencia');
        Schema::dropIfExists('descargas_programa');
        Schema::dropIfExists('versiones_programa');
        Schema::dropIfExists('programas');
        Schema::dropIfExists('servicios_agencia');
        Schema::dropIfExists('proyectos_portafolio');
    }
};
