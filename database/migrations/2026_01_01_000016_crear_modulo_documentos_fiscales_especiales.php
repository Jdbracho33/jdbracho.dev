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
        // 1. Comprobantes de Retención de IVA (Providencia SNAT/2015/0049)
        if (!Schema::hasTable('comprobantes_retencion')) {
            Schema::create('comprobantes_retencion', function (Blueprint $table) {
                $table->id();
                // Numeración obligatoria de 14 caracteres: AAAAMMSSSSSSSS
                $table->string('numero_comprobante', 14)->unique();
                $table->string('periodo_fiscal', 7); // YYYY-MM
                $table->timestamp('fecha_emision');
                $table->foreignId('proveedor_id')->nullable()->constrained('proveedores')->nullOnDelete();
                $table->string('proveedor_rif', 30);
                $table->string('proveedor_nombre', 200);
                $table->text('proveedor_direccion')->nullable();
                $table->string('proveedor_email', 150); // Requisito obligatorio según Providencia
                $table->foreignId('compra_id')->nullable()->constrained('compras')->nullOnDelete();
                $table->string('numero_factura_afectada', 50);
                $table->string('numero_control_afectada', 50);
                $table->date('fecha_factura_afectada');
                $table->decimal('monto_total_factura', 18, 2)->default(0.00);
                $table->decimal('monto_exento', 18, 2)->default(0.00);
                $table->decimal('base_imponible', 18, 2)->default(0.00);
                $table->decimal('alicuota_iva', 5, 2)->default(16.00);
                $table->decimal('impuesto_iva', 18, 2)->default(0.00);
                $table->decimal('porcentaje_retencion', 5, 2)->default(75.00); // 75% o 100%
                $table->decimal('monto_retenido', 18, 2)->default(0.00);
                $table->string('estado', 20)->default('EMITIDO'); // EMITIDO, ANULADO
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 2. Boletos Aéreos / Transporte de Pasajeros (Providencia SNAT/2011/00071 y PA 00093)
        if (!Schema::hasTable('boletos_aereos')) {
            Schema::create('boletos_aereos', function (Blueprint $table) {
                $table->id();
                // Numeración obligatoria de 14 caracteres (ej: 04400000000001)
                $table->string('numero_boleto', 14)->unique();
                $table->string('codigo_operacion', 30);
                $table->string('aerolinea_nombre', 150);
                $table->string('aerolinea_rif', 30);
                $table->text('aerolinea_domicilio')->nullable();
                $table->string('aerolinea_email', 150)->nullable();
                $table->timestamp('fecha_hora_emision');
                $table->string('pasajero_nombre', 150);
                $table->string('pasajero_documento', 30);
                $table->string('pasajero_nacionalidad', 50)->default('Venezolana');
                $table->string('pasajero_email', 150);
                $table->string('pasajero_telefono', 50)->nullable();
                $table->string('origen', 100);
                $table->string('destino', 100);
                $table->string('numero_vuelo', 30);
                $table->dateTime('fecha_hora_vuelo');
                $table->string('clase', 30)->default('Económica');
                $table->decimal('tarifa_base', 18, 2)->default(0.00);
                $table->decimal('tasas_aeroportuarias', 18, 2)->default(0.00);
                $table->decimal('impuesto_iva', 18, 2)->default(0.00);
                $table->decimal('total_bolivares', 18, 2)->default(0.00);
                $table->decimal('total_divisas', 18, 2)->default(0.00);
                $table->decimal('tasa_cambio', 18, 4)->default(1.0000);
                $table->string('estado', 20)->default('EMITIDO');
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('boletos_aereos');
        Schema::dropIfExists('comprobantes_retencion');
    }
};
