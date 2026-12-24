<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('campanas_correo')) {
            Schema::create('campanas_correo', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->string('asunto', 180);
                $table->longText('contenido_markdown');
                $table->string('cta_texto', 80)->nullable();
                $table->string('cta_url', 255)->nullable();
                $table->string('segmento_tipo', 40)->default('todos')->index();
                $table->json('filtros_json')->nullable();
                $table->json('destinatarios_json')->nullable();
                $table->unsignedInteger('total_destinatarios')->default(0);
                $table->unsignedInteger('enviados_count')->default(0);
                $table->unsignedInteger('fallidos_count')->default(0);
                $table->string('estado', 20)->default('completada')->index();
                $table->timestamp('enviado_en')->nullable()->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('campanas_correo');
    }
};
