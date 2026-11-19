<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar las migraciones del Módulo de Terceros (Clientes y Proveedores).
     */
    public function up(): void
    {
        // 1. Catálogo de Clientes
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('tipo_documento', 10)->default('V'); // V, J, G, E, CI, RIF, NIT
            $table->string('numero_documento', 30)->unique()->index();
            $table->string('nombre_razon_social', 160)->index();
            $table->text('direccion')->nullable();
            $table->string('telefono', 50)->nullable();
            $table->string('email', 120)->nullable();
            $table->unsignedSmallInteger('dias_credito')->default(0);
            $table->decimal('limite_credito', 18, 2)->default(0);
            $table->decimal('saldo_pendiente', 18, 2)->default(0);
            $table->string('cuenta_contable_codigo', 40)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 2. Catálogo de Proveedores
        Schema::create('proveedores', function (Blueprint $table) {
            $table->id();
            $table->string('tipo_documento', 10)->default('J');
            $table->string('numero_documento', 30)->unique()->index();
            $table->string('nombre_razon_social', 160)->index();
            $table->string('contacto_nombre', 100)->nullable();
            $table->text('direccion')->nullable();
            $table->string('telefono', 50)->nullable();
            $table->string('email', 120)->nullable();
            $table->unsignedSmallInteger('dias_credito')->default(0);
            $table->decimal('saldo_pendiente', 18, 2)->default(0);
            $table->string('cuenta_contable_codigo', 40)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('proveedores');
        Schema::dropIfExists('clientes');
    }
};
