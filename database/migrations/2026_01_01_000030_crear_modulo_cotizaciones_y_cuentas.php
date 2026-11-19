<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Módulo de Cotizaciones/Presupuestos y Ampliación de Cuentas por Cobrar/Pagar Multimoneda.
     */
    public function up(): void
    {
        // 1. Cabecera de Cotizaciones / Presupuestos
        if (!Schema::hasTable('cotizaciones')) {
            Schema::create('cotizaciones', function (Blueprint $table) {
                $table->id();
                $table->string('numero_cotizacion', 50)->unique()->index();
                $table->foreignId('cliente_id')->constrained('clientes');
                $table->foreignId('deposito_id')->nullable()->constrained('depositos');
                $table->foreignId('usuario_id')->constrained('usuarios');
                $table->decimal('tasa_cambio', 18, 4)->default(1.0);
                $table->date('fecha_emision');
                $table->date('fecha_vencimiento')->index();
                $table->unsignedInteger('dias_vigencia')->default(15);
                $table->unsignedInteger('dias_validez')->default(15);
                $table->decimal('subtotal_neto', 18, 2)->default(0);
                $table->decimal('subtotal', 18, 2)->default(0);
                $table->decimal('monto_exento', 18, 2)->default(0);
                $table->decimal('base_imponible', 18, 2)->default(0);
                $table->decimal('descuento', 18, 2)->default(0);
                $table->decimal('impuesto_iva', 18, 2)->default(0);
                $table->decimal('impuesto', 18, 2)->default(0);
                $table->decimal('total_neto_moneda_base', 18, 2)->default(0);
                $table->decimal('total_neto_moneda_referencia', 18, 2)->default(0);
                $table->decimal('total_bs', 18, 2)->default(0);
                $table->decimal('total_usd', 18, 2)->default(0);
                $table->text('observaciones')->nullable();
                $table->text('notas')->nullable();
                $table->enum('estado', ['PENDIENTE', 'APROBADA', 'CARGADA_EN_POS', 'FACTURADA', 'VENCIDA', 'ANULADA'])->default('PENDIENTE');
                $table->foreignId('factura_id')->nullable()->constrained('facturas')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 2. Líneas de Detalle de Cotizaciones
        if (!Schema::hasTable('detalles_cotizacion')) {
            Schema::create('detalles_cotizacion', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cotizacion_id')->constrained('cotizaciones')->cascadeOnDelete();
                $table->foreignId('producto_id')->constrained('productos');
                $table->foreignId('unidad_medida_id')->nullable()->constrained('unidades_medida');
                $table->decimal('cantidad', 14, 4);
                $table->decimal('factor_conversion', 12, 4)->default(1.0000);
                $table->decimal('precio_unitario_moneda_base', 18, 4)->default(0);
                $table->decimal('precio_unitario_moneda_referencia', 18, 4)->default(0);
                $table->decimal('precio_unitario', 18, 4)->default(0);
                $table->decimal('descuento', 18, 2)->default(0);
                $table->decimal('alicuota_iva', 5, 2)->default(16.00);
                $table->decimal('monto_iva', 18, 2)->default(0);
                $table->decimal('subtotal', 18, 2)->default(0);
                $table->decimal('total', 18, 2)->default(0);
                $table->timestamps();
            });
        }

        // 3. Ampliación de Abonos a Cuentas por Cobrar (Soporte Bimoneda y Diferencial Cambiario)
        if (Schema::hasTable('abonos_cuentas_por_cobrar')) {
            Schema::table('abonos_cuentas_por_cobrar', function (Blueprint $table) {
                if (!Schema::hasColumn('abonos_cuentas_por_cobrar', 'moneda_id')) {
                    $table->foreignId('moneda_id')->nullable()->after('metodo_pago_id')->constrained('monedas');
                }
                if (!Schema::hasColumn('abonos_cuentas_por_cobrar', 'moneda')) {
                    $table->string('moneda', 10)->nullable()->after('moneda_id');
                }
                if (!Schema::hasColumn('abonos_cuentas_por_cobrar', 'monto_en_moneda')) {
                    $table->decimal('monto_en_moneda', 18, 2)->nullable()->after('monto');
                }
                if (!Schema::hasColumn('abonos_cuentas_por_cobrar', 'tasa_cambio')) {
                    $table->decimal('tasa_cambio', 18, 4)->nullable()->after('monto_en_moneda');
                }
                if (!Schema::hasColumn('abonos_cuentas_por_cobrar', 'diferencial_cambiario')) {
                    $table->decimal('diferencial_cambiario', 18, 2)->default(0)->after('tasa_cambio');
                }
                if (!Schema::hasColumn('abonos_cuentas_por_cobrar', 'notas')) {
                    $table->text('notas')->nullable()->after('referencia');
                }
                if (!Schema::hasColumn('abonos_cuentas_por_cobrar', 'comprobante_diario_id')) {
                    $table->foreignId('comprobante_diario_id')->nullable()->after('usuario_id')->constrained('comprobantes_diario')->nullOnDelete();
                }
            });
        }

        // 4. Ampliación de Abonos a Cuentas por Pagar (Soporte Bimoneda y Contabilidad)
        if (Schema::hasTable('abonos_cuentas_por_pagar')) {
            Schema::table('abonos_cuentas_por_pagar', function (Blueprint $table) {
                if (!Schema::hasColumn('abonos_cuentas_por_pagar', 'moneda_id')) {
                    $table->foreignId('moneda_id')->nullable()->after('metodo_pago_id')->constrained('monedas');
                }
                if (!Schema::hasColumn('abonos_cuentas_por_pagar', 'moneda')) {
                    $table->string('moneda', 10)->nullable()->after('moneda_id');
                }
                if (!Schema::hasColumn('abonos_cuentas_por_pagar', 'monto_en_moneda')) {
                    $table->decimal('monto_en_moneda', 18, 2)->nullable()->after('monto');
                }
                if (!Schema::hasColumn('abonos_cuentas_por_pagar', 'tasa_cambio')) {
                    $table->decimal('tasa_cambio', 18, 4)->nullable()->after('monto_en_moneda');
                }
                if (!Schema::hasColumn('abonos_cuentas_por_pagar', 'diferencial_cambiario')) {
                    $table->decimal('diferencial_cambiario', 18, 2)->default(0)->after('tasa_cambio');
                }
                if (!Schema::hasColumn('abonos_cuentas_por_pagar', 'notas')) {
                    $table->text('notas')->nullable()->after('referencia');
                }
                if (!Schema::hasColumn('abonos_cuentas_por_pagar', 'comprobante_diario_id')) {
                    $table->foreignId('comprobante_diario_id')->nullable()->after('usuario_id')->constrained('comprobantes_diario')->nullOnDelete();
                }
            });
        }

        // 5. Columnas de días de crédito y retención de IVA en Proveedores
        if (Schema::hasTable('proveedores')) {
            Schema::table('proveedores', function (Blueprint $table) {
                if (!Schema::hasColumn('proveedores', 'dias_credito')) {
                    $table->unsignedInteger('dias_credito')->default(0)->after('nombre_razon_social');
                }
                if (!Schema::hasColumn('proveedores', 'porcentaje_retencion_iva')) {
                    $table->decimal('porcentaje_retencion_iva', 5, 2)->default(75.00)->after('dias_credito');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detalles_cotizacion');
        Schema::dropIfExists('cotizaciones');
    }
};
