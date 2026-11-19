<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabla de Configuración Maestra del Sistema, Licencia, Bloqueo (Kill Switch) y Almacenamiento.
     */
    public function up(): void
    {
        Schema::create('configuracion_sistema', function (Blueprint $table) {
            $table->id();
            $table->boolean('sistema_activo')->default(true);
            $table->text('mensaje_bloqueo')->nullable();
            $table->string('codigo_secreto_acceso', 60)->default('root0');
            $table->decimal('almacenamiento_maximo_mb', 10, 2)->default(1024.00);
            $table->string('telefono_soporte_licencia', 60)->nullable();
            $table->timestamp('ultimo_bloqueo_en')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('configuracion_sistema');
    }
};
