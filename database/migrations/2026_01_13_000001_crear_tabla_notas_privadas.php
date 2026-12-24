<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notas_privadas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->text('titulo_cifrado');
            $table->longText('contenido_cifrado');
            $table->text('categoria_cifrada')->nullable();
            $table->text('etiquetas_cifradas')->nullable();
            $table->string('color', 20)->default('slate');
            $table->boolean('fijada')->default(false);
            $table->boolean('archivada')->default(false);
            $table->unsignedTinyInteger('cifrado_version')->default(1);
            $table->timestamps();

            $table->index(['usuario_id', 'archivada', 'fijada', 'updated_at'], 'idx_notas_privadas_usr_estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notas_privadas');
    }
};
