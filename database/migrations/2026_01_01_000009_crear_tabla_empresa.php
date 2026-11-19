<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar las migraciones de Configuración y Datos de la Empresa.
     */
    public function up(): void
    {
        Schema::create('empresa', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_razon_social', 150);
            $table->string('nombre_comercial', 150)->nullable();
            $table->string('identificacion_fiscal', 30); // RIF / NIT / Cédula
            $table->string('propietario_representante', 120)->nullable(); // Dueño / Propietario
            $table->text('direccion')->nullable();
            $table->string('ciudad', 100)->nullable();
            $table->string('telefono_principal', 40)->nullable();
            $table->string('telefono_secundario', 40)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('slogan', 255)->nullable();
            $table->text('pie_factura')->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('empresa');
    }
};
