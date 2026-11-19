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
        // 1. Agregar campos de control de vuelto / cambio a la tabla de facturas
        if (Schema::hasTable('facturas')) {
            Schema::table('facturas', function (Blueprint $table) {
                if (!Schema::hasColumn('facturas', 'monto_recibido_base')) {
                    $table->decimal('monto_recibido_base', 18, 2)->default(0)->after('total_neto_moneda_referencia');
                }
                if (!Schema::hasColumn('facturas', 'monto_recibido_ref')) {
                    $table->decimal('monto_recibido_ref', 18, 2)->default(0)->after('monto_recibido_base');
                }
                if (!Schema::hasColumn('facturas', 'monto_cambio_base')) {
                    $table->decimal('monto_cambio_base', 18, 2)->default(0)->after('monto_recibido_ref');
                }
                if (!Schema::hasColumn('facturas', 'monto_cambio_ref')) {
                    $table->decimal('monto_cambio_ref', 18, 2)->default(0)->after('monto_cambio_base');
                }
                if (!Schema::hasColumn('facturas', 'metodo_cambio')) {
                    $table->string('metodo_cambio', 50)->nullable()->default('EFECTIVO_BS')->after('monto_cambio_ref');
                }
            });
        }

        // 2. Crear tabla de Arqueos y Cierres de Caja (Corte X y Cierre Z)
        if (!Schema::hasTable('arqueos_caja')) {
            Schema::create('arqueos_caja', function (Blueprint $table) {
                $table->id();
                $table->foreignId('caja_id')->constrained('cajas')->cascadeOnDelete();
                $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
                $table->timestamp('fecha_apertura')->useCurrent();
                $table->timestamp('fecha_cierre')->nullable();
                
                // Fondos iniciales en gaveta (Base de caja)
                $table->decimal('monto_inicial_bs', 18, 2)->default(0.00);
                $table->decimal('monto_inicial_usd', 18, 2)->default(0.00);
                
                // Totales recaudados discriminados por método de pago
                $table->decimal('ventas_efectivo_bs', 18, 2)->default(0.00);
                $table->decimal('ventas_efectivo_usd', 18, 2)->default(0.00);
                $table->decimal('ventas_pago_movil_bs', 18, 2)->default(0.00);
                $table->decimal('ventas_punto_venta_bs', 18, 2)->default(0.00);
                $table->decimal('ventas_transferencia_bs', 18, 2)->default(0.00);
                $table->decimal('ventas_credito_bs', 18, 2)->default(0.00);
                
                // Vueltos entregados discriminados
                $table->decimal('vueltos_entregados_bs', 18, 2)->default(0.00);
                $table->decimal('vueltos_entregados_usd', 18, 2)->default(0.00);
                
                // Saldos esperados en efectivo calculados por el sistema
                // Formula Bs: monto_inicial_bs + ventas_efectivo_bs - vueltos_entregados_bs
                $table->decimal('total_esperado_efectivo_bs', 18, 2)->default(0.00);
                // Formula USD: monto_inicial_usd + ventas_efectivo_usd - vueltos_entregados_usd
                $table->decimal('total_esperado_efectivo_usd', 18, 2)->default(0.00);
                
                // Montos contados físicamente por el cajero
                $table->decimal('monto_real_efectivo_bs', 18, 2)->nullable();
                $table->decimal('monto_real_efectivo_usd', 18, 2)->nullable();
                
                // Diferencias (Sobrante > 0, Faltante < 0, Cuadrado = 0)
                $table->decimal('diferencia_bs', 18, 2)->default(0.00);
                $table->decimal('diferencia_usd', 18, 2)->default(0.00);
                
                $table->integer('total_facturas')->default(0);
                $table->string('tipo_cierre', 30)->default('DEFINITIVO_CIERRE_Z'); // PARCIAL_CORTE_X o DEFINITIVO_CIERRE_Z
                $table->string('estado', 20)->default('ABIERTA'); // ABIERTA, CERRADA
                $table->text('observaciones')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('arqueos_caja');

        if (Schema::hasTable('facturas')) {
            Schema::table('facturas', function (Blueprint $table) {
                $columnas = ['monto_recibido_base', 'monto_recibido_ref', 'monto_cambio_base', 'monto_cambio_ref', 'metodo_cambio'];
                foreach ($columnas as $col) {
                    if (Schema::hasColumn('facturas', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
