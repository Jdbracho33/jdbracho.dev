<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Movimientos de Caja Menor: Sangrías y Avances de Efectivo (con PIN de supervisor)
        if (!Schema::hasTable('movimientos_caja')) {
            Schema::create('movimientos_caja', function (Blueprint $table) {
                $table->id();
                $table->foreignId('caja_id')->constrained('cajas')->cascadeOnDelete();
                $table->foreignId('usuario_id')->constrained('usuarios'); // Cajero
                $table->foreignId('supervisor_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->string('tipo', 30); // SANGRIA, AVANCE, GASTO_MENOR, INGRESO_EXTRA
                $table->string('moneda_codigo', 10)->default('VES'); // VES o USD
                $table->decimal('monto', 18, 2);
                $table->decimal('monto_equivalente_ref', 18, 2)->default(0);
                $table->string('motivo', 255);
                $table->string('comprobante_numero', 50)->nullable();
                $table->timestamp('fecha_hora')->useCurrent();
                $table->timestamps();
            });
        }

        // 2. Cuentas Bancarias y Tesorería
        if (!Schema::hasTable('cuentas_bancarias')) {
            Schema::create('cuentas_bancarias', function (Blueprint $table) {
                $table->id();
                $table->string('banco_nombre', 100);
                $table->string('numero_cuenta', 50)->unique();
                $table->string('tipo_cuenta', 30)->default('CORRIENTE'); // CORRIENTE, AHORRO, INTERNACIONAL
                $table->foreignId('moneda_id')->constrained('monedas');
                $table->decimal('saldo_actual', 18, 2)->default(0.00);
                $table->string('cuenta_contable_codigo', 40)->nullable();
                $table->boolean('activa')->default(true);
                $table->timestamps();
            });
        }

        // 3. Comprobantes de Retención de ISLR (Decreto 1.808)
        if (!Schema::hasTable('comprobantes_retencion_islr')) {
            Schema::create('comprobantes_retencion_islr', function (Blueprint $table) {
                $table->id();
                $table->string('numero_comprobante', 20)->unique();
                $table->string('periodo_fiscal', 7); // YYYY-MM
                $table->timestamp('fecha_emision')->useCurrent();
                $table->foreignId('proveedor_id')->constrained('proveedores');
                $table->string('proveedor_rif', 30);
                $table->string('proveedor_nombre', 200);
                $table->foreignId('compra_id')->nullable()->constrained('compras')->nullOnDelete();
                $table->string('numero_factura_afectada', 50);
                $table->string('numero_control_afectada', 50);
                $table->string('codigo_concepto_seniat', 10)->default('001'); // Código tabulador SENIAT ISLR
                $table->string('descripcion_concepto', 255);
                $table->decimal('base_imponible', 18, 2)->default(0.00);
                $table->decimal('porcentaje_retencion', 5, 2)->default(1.00); // 1%, 2%, 3%, 5%
                $table->decimal('sustraendo_bs', 18, 2)->default(0.00);
                $table->decimal('monto_retenido', 18, 2)->default(0.00);
                $table->string('estado', 20)->default('EMITIDO'); // EMITIDO, ANULADO
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 4. Tickets en Espera (Parking de Ventas POS)
        if (!Schema::hasTable('tickets_en_espera')) {
            Schema::create('tickets_en_espera', function (Blueprint $table) {
                $table->id();
                $table->string('codigo_ticket', 40)->unique();
                $table->foreignId('caja_id')->constrained('cajas')->cascadeOnDelete();
                $table->foreignId('usuario_id')->constrained('usuarios');
                $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
                $table->string('cliente_nombre', 150)->nullable();
                $table->json('contenido_carrito');
                $table->decimal('total_estimado_ref', 18, 2)->default(0.00);
                $table->decimal('total_estimado_base', 18, 2)->default(0.00);
                $table->string('estado', 20)->default('EN_ESPERA'); // EN_ESPERA, RECUPERADO, DESCARTADO
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets_en_espera');
        Schema::dropIfExists('comprobantes_retencion_islr');
        Schema::dropIfExists('cuentas_bancarias');
        Schema::dropIfExists('movimientos_caja');
    }
};
