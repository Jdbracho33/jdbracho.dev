<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('registros_auditoria')) {
            Schema::create('registros_auditoria', function (Blueprint $table) {
                $table->id();
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->string('accion', 80)->index();
                $table->string('entidad_tipo', 120)->nullable();
                $table->unsignedBigInteger('entidad_id')->nullable();
                $table->string('descripcion', 255);
                $table->json('cambios_json')->nullable();
                $table->string('direccion_ip', 45)->nullable();
                $table->string('agente_usuario', 300)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();

                $table->index(['entidad_tipo', 'entidad_id'], 'idx_auditoria_entidad');
                $table->index(['usuario_id', 'created_at'], 'idx_auditoria_usuario_fecha');
            });
        }

        if (! Schema::hasTable('evaluaciones_modulo')) {
            Schema::create('evaluaciones_modulo', function (Blueprint $table) {
                $table->id();
                $table->foreignId('modulo_curso_id')->unique()->constrained('modulos_curso')->cascadeOnDelete();
                $table->string('titulo', 180);
                $table->string('descripcion', 400)->nullable();
                $table->unsignedTinyInteger('puntaje_minimo')->default(70);
                $table->boolean('obligatoria')->default(true);
                $table->boolean('activa')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('preguntas_evaluacion')) {
            Schema::create('preguntas_evaluacion', function (Blueprint $table) {
                $table->id();
                $table->foreignId('evaluacion_modulo_id')->constrained('evaluaciones_modulo')->cascadeOnDelete();
                $table->string('enunciado', 400);
                $table->json('opciones_json');
                $table->unsignedTinyInteger('indice_correcto')->default(0);
                $table->unsignedSmallInteger('orden')->default(1);
                $table->timestamps();

                $table->index(['evaluacion_modulo_id', 'orden'], 'idx_preguntas_evaluacion_orden');
            });
        }

        if (! Schema::hasTable('intentos_evaluacion')) {
            Schema::create('intentos_evaluacion', function (Blueprint $table) {
                $table->id();
                $table->foreignId('evaluacion_modulo_id')->constrained('evaluaciones_modulo')->cascadeOnDelete();
                $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
                $table->json('respuestas_json');
                $table->unsignedTinyInteger('puntaje_porcentaje')->default(0);
                $table->boolean('aprobado')->default(false);
                $table->timestamp('completado_en')->useCurrent();
                $table->timestamps();

                $table->index(['evaluacion_modulo_id', 'usuario_id', 'aprobado'], 'idx_intentos_eval_usuario');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('intentos_evaluacion');
        Schema::dropIfExists('preguntas_evaluacion');
        Schema::dropIfExists('evaluaciones_modulo');
        Schema::dropIfExists('registros_auditoria');
    }
};
