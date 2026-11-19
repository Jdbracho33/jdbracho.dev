<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar las migraciones del Módulo de Nómina y Recursos Humanos.
     */
    public function up(): void
    {
        // 1. Departamentos
        Schema::create('departamentos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('descripcion', 200)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 2. Cargos o Puestos de Trabajo
        Schema::create('cargos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('departamento_id')->constrained('departamentos');
            $table->string('nombre', 100);
            $table->decimal('salario_base_mensual', 18, 2)->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 3. Ficha Maestra de Empleados
        Schema::create('empleados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cargo_id')->constrained('cargos');
            $table->string('tipo_documento', 10)->default('V');
            $table->string('numero_documento', 30)->unique()->index();
            $table->string('nombres', 80);
            $table->string('apellidos', 80);
            $table->string('email', 120)->nullable();
            $table->string('telefono', 40)->nullable();
            $table->date('fecha_ingreso');
            $table->decimal('salario_base', 18, 2);
            $table->enum('frecuencia_pago', ['QUINCENAL', 'MENSUAL'])->default('QUINCENAL');
            $table->string('cuenta_bancaria', 50)->nullable();
            $table->enum('estado', ['ACTIVO', 'VACACIONES', 'SUSPENDIDO', 'RETIRADO'])->default('ACTIVO');
            $table->timestamps();
        });

        // 4. Catálogo de Conceptos de Nómina (Asignaciones y Deducciones)
        Schema::create('conceptos_nomina', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('descripcion', 120);
            $table->enum('tipo', ['ASIGNACION', 'DEDUCCION']);
            $table->enum('tipo_calculo', ['FIJO', 'PORCENTAJE', 'HORAS_EXTRAS']);
            $table->decimal('porcentaje', 6, 2)->default(0); // Ej: 4% SSO, 0.5% Paro Forzoso
            $table->decimal('monto_fijo', 18, 2)->default(0);
            $table->boolean('aplica_a_todos')->default(false);
            $table->string('cuenta_contable_codigo', 40)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 5. Cabecera de Nómina Procesada
        Schema::create('nominas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_periodo', 40)->unique();
            $table->string('descripcion', 160);
            $table->enum('frecuencia', ['QUINCENAL', 'MENSUAL'])->default('QUINCENAL');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->decimal('total_asignaciones', 18, 2)->default(0);
            $table->decimal('total_deducciones', 18, 2)->default(0);
            $table->decimal('total_neto', 18, 2)->default(0);
            $table->enum('estado', ['BORRADOR', 'APROBADA', 'PAGADA'])->default('BORRADOR');
            $table->foreignId('comprobante_diario_id')->nullable()->constrained('comprobantes_diario')->nullOnDelete();
            $table->foreignId('usuario_id')->constrained('usuarios');
            $table->timestamps();
        });

        // 6. Recibo / Renglones de Nómina por Empleado
        Schema::create('detalles_nomina', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nomina_id')->constrained('nominas')->cascadeOnDelete();
            $table->foreignId('empleado_id')->constrained('empleados');
            $table->foreignId('concepto_nomina_id')->constrained('conceptos_nomina');
            $table->enum('tipo', ['ASIGNACION', 'DEDUCCION']);
            $table->decimal('cantidad_horas', 6, 2)->default(0);
            $table->decimal('monto', 18, 2);
            $table->timestamps();
        });
    }

    /**
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('detalles_nomina');
        Schema::dropIfExists('nominas');
        Schema::dropIfExists('conceptos_nomina');
        Schema::dropIfExists('empleados');
        Schema::dropIfExists('cargos');
        Schema::dropIfExists('departamentos');
    }
};
