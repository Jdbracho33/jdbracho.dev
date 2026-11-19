<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar las migraciones del Módulo de Facturación, Ventas y Cuentas por Cobrar.
     */
    public function up(): void
    {
        // 1. Cabecera de Facturas y Documentos de Venta Fiscal
        Schema::create('facturas', function (Blueprint $table) {
            $table->id();
            $table->string('numero_factura', 40)->unique()->index();
            $table->string('numero_control_fiscal', 50)->nullable()->unique()->index(); // Requisito fiscal estilo Saint/A2
            $table->enum('tipo_documento', ['FACTURA', 'NOTA_ENTREGA', 'NOTA_CREDITO', 'NOTA_DEBITO'])->default('FACTURA');
            $table->foreignId('factura_origen_id')->nullable()->constrained('facturas')->nullOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes');
            $table->foreignId('deposito_id')->constrained('depositos');
            $table->foreignId('moneda_id')->constrained('monedas');
            $table->decimal('tasa_cambio', 18, 4); // Tasa aplicada en la operación
            $table->date('fecha_emision')->index();
            $table->date('fecha_vencimiento')->nullable();
            
            // Discriminación fiscal de bases imponibles e impuestos
            $table->decimal('subtotal_neto', 18, 2)->default(0);
            $table->decimal('monto_exento', 18, 2)->default(0);
            $table->decimal('base_imponible_general', 18, 2)->default(0);
            $table->decimal('impuesto_general', 18, 2)->default(0); // IVA General 16%
            $table->decimal('base_imponible_reducida', 18, 2)->default(0);
            $table->decimal('impuesto_reducido', 18, 2)->default(0); // IVA Reducido 8%
            $table->decimal('descuento_porcentaje', 5, 2)->default(0);
            $table->decimal('descuento_monto', 18, 2)->default(0);
            
            // Totales bimoneda
            $table->decimal('total_bruto', 18, 2)->default(0);
            $table->decimal('total_neto_moneda_base', 18, 2)->default(0);
            $table->decimal('total_neto_moneda_referencia', 18, 2)->default(0);
            
            $table->enum('estado', ['PAGADA', 'PENDIENTE', 'PARCIAL', 'ANULADA'])->default('PAGADA');
            $table->string('motivo_anulacion', 255)->nullable();
            $table->foreignId('comprobante_diario_id')->nullable()->constrained('comprobantes_diario')->nullOnDelete();
            $table->foreignId('usuario_id')->constrained('usuarios');
            $table->timestamps();
        });

        // 2. Líneas de Detalle de la Factura
        Schema::create('detalles_factura', function (Blueprint $table) {
            $table->id();
            $table->foreignId('factura_id')->constrained('facturas')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos');
            $table->foreignId('unidad_medida_id')->constrained('unidades_medida');
            $table->decimal('factor_conversion', 12, 4)->default(1.0000);
            $table->decimal('cantidad', 14, 4);
            $table->decimal('precio_unitario_moneda_base', 18, 4);
            $table->decimal('precio_unitario_moneda_ref', 18, 4);
            $table->decimal('costo_unitario', 18, 4)->default(0); // Para costeo y asiento contable de costo de venta
            $table->decimal('alicuota_iva', 5, 2)->default(16.00);
            $table->decimal('monto_iva', 18, 2)->default(0);
            $table->decimal('subtotal', 18, 2);
            $table->decimal('total', 18, 2);
            $table->timestamps();
        });

        // 3. Pagos / Cobros Combinados (Split Payment Multimoneda)
        Schema::create('pagos_factura', function (Blueprint $table) {
            $table->id();
            $table->foreignId('factura_id')->constrained('facturas')->cascadeOnDelete();
            $table->foreignId('metodo_pago_id')->constrained('metodos_pago');
            $table->foreignId('moneda_id')->constrained('monedas');
            $table->decimal('tasa_cambio_pago', 18, 4);
            $table->decimal('monto_en_moneda', 18, 2);         // Lo pagado en la divisa elegida
            $table->decimal('monto_equivalente_base', 18, 2);   // Valor convertido a moneda base
            $table->string('referencia_operacion', 80)->nullable();
            $table->string('banco_origen', 80)->nullable();
            $table->string('notas', 200)->nullable();
            $table->timestamps();
        });

        // 4. Cuentas por Cobrar (Ventas a Crédito)
        Schema::create('cuentas_por_cobrar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes');
            $table->foreignId('factura_id')->constrained('facturas')->cascadeOnDelete();
            $table->decimal('monto_total', 18, 2);
            $table->decimal('monto_abonado', 18, 2)->default(0);
            $table->decimal('monto_restante', 18, 2);
            $table->date('fecha_emision');
            $table->date('fecha_vencimiento')->index();
            $table->enum('estado', ['PENDIENTE', 'PARCIAL', 'PAGADA', 'VENCIDA'])->default('PENDIENTE');
            $table->timestamps();
        });

        // 5. Historial de Abonos a Cuentas por Cobrar
        Schema::create('abonos_cuentas_por_cobrar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuenta_por_cobrar_id')->constrained('cuentas_por_cobrar')->cascadeOnDelete();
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
        Schema::dropIfExists('abonos_cuentas_por_cobrar');
        Schema::dropIfExists('cuentas_por_cobrar');
        Schema::dropIfExists('pagos_factura');
        Schema::dropIfExists('detalles_factura');
        Schema::dropIfExists('facturas');
    }
};
