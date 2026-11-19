<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar las migraciones del Módulo de Compras, Gastos y Cuentas por Pagar.
     */
    public function up(): void
    {
        // 1. Cabecera de Compras (Libro de Compras Fiscal)
        Schema::create('compras', function (Blueprint $table) {
            $table->id();
            $table->string('numero_factura_proveedor', 50)->index();
            $table->string('numero_control_proveedor', 50)->nullable()->index();
            $table->foreignId('proveedor_id')->constrained('proveedores');
            $table->foreignId('deposito_id')->constrained('depositos');
            $table->foreignId('moneda_id')->constrained('monedas');
            $table->decimal('tasa_cambio', 18, 4);
            $table->date('fecha_emision');
            $table->date('fecha_registro')->index();
            
            // Discriminación fiscal para el Libro de Compras
            $table->decimal('subtotal_neto', 18, 2)->default(0);
            $table->decimal('monto_exento', 18, 2)->default(0);
            $table->decimal('base_imponible_general', 18, 2)->default(0);
            $table->decimal('impuesto_general', 18, 2)->default(0); // Crédito Fiscal IVA 16%
            $table->decimal('base_imponible_reducida', 18, 2)->default(0);
            $table->decimal('impuesto_reducido', 18, 2)->default(0); // Crédito Fiscal IVA 8%
            $table->decimal('total_neto_moneda_base', 18, 2)->default(0);
            $table->decimal('total_neto_moneda_referencia', 18, 2)->default(0);
            
            $table->enum('estado', ['PAGADA', 'PENDIENTE', 'ANULADA'])->default('PAGADA');
            $table->foreignId('comprobante_diario_id')->nullable()->constrained('comprobantes_diario')->nullOnDelete();
            $table->foreignId('usuario_id')->constrained('usuarios');
            $table->timestamps();
        });

        // 2. Líneas de Detalle de Compra
        Schema::create('detalles_compra', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compra_id')->constrained('compras')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos');
            $table->foreignId('unidad_medida_id')->constrained('unidades_medida');
            $table->decimal('cantidad', 14, 4);
            $table->decimal('precio_unitario', 18, 4);
            $table->decimal('alicuota_iva', 5, 2)->default(16.00);
            $table->decimal('monto_iva', 18, 2)->default(0);
            $table->decimal('subtotal', 18, 2);
            $table->decimal('total', 18, 2);
            $table->timestamps();
        });

        // 3. Cuentas por Pagar a Proveedores
        Schema::create('cuentas_por_pagar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proveedor_id')->constrained('proveedores');
            $table->foreignId('compra_id')->constrained('compras')->cascadeOnDelete();
            $table->decimal('monto_total', 18, 2);
            $table->decimal('monto_abonado', 18, 2)->default(0);
            $table->decimal('monto_restante', 18, 2);
            $table->date('fecha_emision');
            $table->date('fecha_vencimiento')->index();
            $table->enum('estado', ['PENDIENTE', 'PARCIAL', 'PAGADA', 'VENCIDA'])->default('PENDIENTE');
            $table->timestamps();
        });

        // 4. Abonos y Pagos a Cuentas por Pagar
        Schema::create('abonos_cuentas_por_pagar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuenta_por_pagar_id')->constrained('cuentas_por_pagar')->cascadeOnDelete();
            $table->foreignId('metodo_pago_id')->constrained('metodos_pago');
            $table->decimal('monto', 18, 2);
            $table->date('fecha');
            $table->string('referencia', 80)->nullable();
            $table->foreignId('usuario_id')->constrained('usuarios');
            $table->timestamps();
        });
    }

    /**
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('abonos_cuentas_por_pagar');
        Schema::dropIfExists('cuentas_por_pagar');
        Schema::dropIfExists('detalles_compra');
        Schema::dropIfExists('compras');
    }
};
