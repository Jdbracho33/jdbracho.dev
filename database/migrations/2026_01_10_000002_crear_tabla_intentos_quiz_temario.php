<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('intentos_quiz_temario')) {
            Schema::create('intentos_quiz_temario', function (Blueprint $table): void {
                $table->id();
                $table->string('evaluable_type', 160);
                $table->unsignedBigInteger('evaluable_id');
                $table->string('etapa_id', 64);
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->string('sesion_clave', 120)->nullable();
                $table->json('respuestas_json');
                $table->unsignedSmallInteger('correctas')->default(0);
                $table->unsignedSmallInteger('total_preguntas')->default(0);
                $table->unsignedTinyInteger('puntaje_porcentaje')->default(0);
                $table->timestamp('completado_en');
                $table->timestamps();

                $table->index(['evaluable_type', 'evaluable_id', 'etapa_id'], 'idx_quiz_temario_recurso_etapa');
                $table->index(['usuario_id', 'evaluable_type', 'evaluable_id'], 'idx_quiz_temario_usuario_recurso');
                $table->index(['sesion_clave', 'evaluable_type', 'evaluable_id'], 'idx_quiz_temario_sesion_recurso');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('intentos_quiz_temario');
    }
};
