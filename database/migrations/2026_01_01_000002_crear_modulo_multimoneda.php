<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar las migraciones del Módulo Multimoneda y Métodos de Pago.
     */
    public function up(): void
    {
        // 1. Catálogo de Monedas
        Schema::create('monedas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 5)->unique(); // Ej: 'VES', 'USD', 'EUR'
            $table->string('nombre', 60);
            $table->string('simbolo', 10);        // Ej: 'Bs.', '$', '€'
            $table->boolean('es_moneda_base')->default(false);
            $table->boolean('es_referencia')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 2. Historial de Tasas de Cambio Diarias
        Schema::create('tasas_cambio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('moneda_origen_id')->index()->constrained('monedas');
            $table->foreignId('moneda_destino_id')->index()->constrained('monedas');
            $table->decimal('tasa', 18, 4); // Alta precisión para tasas cambiarias
            $table->date('fecha')->index();
            $table->string('fuente', 100)->default('Oficial');
            $table->boolean('activa')->default(true);
            $table->timestamps();

            $table->index(['moneda_origen_id', 'moneda_destino_id', 'activa'], 'tasas_origen_destino_activa_idx');
        });

        // 3. Catálogo de Métodos de Pago (Split Payment y Multimoneda)
        Schema::create('metodos_pago', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80);
            $table->string('codigo', 40)->unique(); // EFECTIVO_LOCAL, EFECTIVO_DIVISA, PUNTO_VENTA, PAGO_MOVIL, ZELLE, TRANSFERENCIA, CREDITO
            $table->foreignId('moneda_id')->nullable()->constrained('monedas')->nullOnDelete();
            $table->boolean('requiere_referencia')->default(false);
            $table->boolean('permite_cambio')->default(true);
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
        Schema::dropIfExists('metodos_pago');
        Schema::dropIfExists('tasas_cambio');
        Schema::dropIfExists('monedas');
    }
};
