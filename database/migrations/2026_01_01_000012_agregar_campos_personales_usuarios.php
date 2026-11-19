<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar las migraciones: agregar datos personales (cédula, teléfono, dirección) a usuarios.
     */
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->string('cedula', 30)->nullable()->unique()->after('nombre');
            $table->string('telefono', 50)->nullable()->after('email');
            $table->text('direccion')->nullable()->after('telefono');
        });
    }

    /**
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn(['cedula', 'telefono', 'direccion']);
        });
    }
};
