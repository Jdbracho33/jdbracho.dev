<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar las migraciones del Módulo de Contabilidad Automatizada.
     */
    public function up(): void
    {
        // 1. Plan Jerárquico de Cuentas Contables
        Schema::create('cuentas_contables', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 40)->unique(); // Ej: '1.1.01.01.001'
            $table->string('nombre', 150);
            $table->enum('tipo', ['ACTIVO', 'PASIVO', 'PATRIMONIO', 'INGRESO', 'COSTO', 'GASTO']);
            $table->enum('naturaleza', ['DEUDORA', 'ACREEDORA']);
            $table->unsignedTinyInteger('nivel')->default(1); // Nivel 1 a 5
            $table->foreignId('cuenta_padre_id')->nullable()->constrained('cuentas_contables')->nullOnDelete();
            $table->boolean('permite_movimiento')->default(true); // Solo cuentas detalle/auxiliares
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 2. Comprobantes / Asientos de Libro Diario
        Schema::create('comprobantes_diario', function (Blueprint $table) {
            $table->id();
            $table->string('numero_asiento', 40)->unique();
            $table->date('fecha')->index();
            $table->string('concepto', 255);
            $table->enum('modulo_origen', [
                'VENTAS', 'COMPRAS', 'COBROS', 'PAGOS', 'NOMINA', 'INVENTARIO', 'AJUSTE', 'MANUAL'
            ]);
            $table->string('documento_referencia', 50)->nullable();
            $table->decimal('total_debe', 18, 2)->default(0);
            $table->decimal('total_haber', 18, 2)->default(0);
            $table->enum('estado', ['BORRADOR', 'APROBADO', 'ANULADO'])->default('APROBADO');
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->timestamps();
        });

        // 3. Detalles de Asiento Contable (Partida Doble)
        Schema::create('asientos_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comprobante_diario_id')->constrained('comprobantes_diario')->cascadeOnDelete();
            $table->foreignId('cuenta_contable_id')->constrained('cuentas_contables');
            $table->decimal('debito', 18, 2)->default(0);
            $table->decimal('credito', 18, 2)->default(0);
            $table->string('referencia_individual', 120)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('asientos_detalles');
        Schema::dropIfExists('comprobantes_diario');
        Schema::dropIfExists('cuentas_contables');
    }
};
