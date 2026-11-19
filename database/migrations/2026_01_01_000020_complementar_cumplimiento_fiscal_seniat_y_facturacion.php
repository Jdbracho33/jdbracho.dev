<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar las migraciones: Complemento Fiscal SENIAT (PA 00093), IGTF 3%, Alícuota Suntuaria e Imprenta Digital.
     */
    public function up(): void
    {
        // 1. Ampliar campos de facturas para IGTF 3%, Alícuota Suntuaria (+15%), Imprenta Digital y Contingencia
        if (Schema::hasTable('facturas')) {
            Schema::table('facturas', function (Blueprint $table) {
                // IGTF 3% quirúrgico sobre pagos en divisas
                if (!Schema::hasColumn('facturas', 'aplica_igtf')) {
                    $table->boolean('aplica_igtf')->default(false)->after('descuento_monto');
                }
                if (!Schema::hasColumn('facturas', 'porcentaje_igtf')) {
                    $table->decimal('porcentaje_igtf', 5, 2)->default(3.00)->after('aplica_igtf');
                }
                if (!Schema::hasColumn('facturas', 'base_igtf_base')) {
                    $table->decimal('base_igtf_base', 18, 2)->default(0.00)->after('porcentaje_igtf');
                }
                if (!Schema::hasColumn('facturas', 'monto_igtf_base')) {
                    $table->decimal('monto_igtf_base', 18, 2)->default(0.00)->after('base_igtf_base');
                }
                if (!Schema::hasColumn('facturas', 'base_igtf_ref')) {
                    $table->decimal('base_igtf_ref', 18, 2)->default(0.00)->after('monto_igtf_base');
                }
                if (!Schema::hasColumn('facturas', 'monto_igtf_ref')) {
                    $table->decimal('monto_igtf_ref', 18, 2)->default(0.00)->after('base_igtf_ref');
                }

                // Alícuota adicional suntuaria (IVA 15% sobrealícuota = 31% total)
                if (!Schema::hasColumn('facturas', 'base_imponible_suntuaria')) {
                    $table->decimal('base_imponible_suntuaria', 18, 2)->default(0.00)->after('impuesto_reducido');
                }
                if (!Schema::hasColumn('facturas', 'impuesto_suntuario')) {
                    $table->decimal('impuesto_suntuario', 18, 2)->default(0.00)->after('base_imponible_suntuaria');
                }

                // Cumplimiento Imprenta Digital SENIAT / PA 00093
                if (!Schema::hasColumn('facturas', 'codigo_seguridad_qr')) {
                    $table->string('codigo_seguridad_qr', 255)->nullable()->after('numero_control_fiscal');
                }
                if (!Schema::hasColumn('facturas', 'hash_fiscal_digital')) {
                    $table->string('hash_fiscal_digital', 128)->nullable()->after('codigo_seguridad_qr');
                }
                if (!Schema::hasColumn('facturas', 'estado_imprenta_digital')) {
                    $table->string('estado_imprenta_digital', 30)->default('PENDIENTE')->after('hash_fiscal_digital'); // PENDIENTE, VALIDADA, ERROR, CONTINGENCIA
                }
                if (!Schema::hasColumn('facturas', 'es_contingencia')) {
                    $table->boolean('es_contingencia')->default(false)->after('estado_imprenta_digital');
                }
                if (!Schema::hasColumn('facturas', 'motivo_contingencia')) {
                    $table->string('motivo_contingencia', 255)->nullable()->after('es_contingencia');
                }
                if (!Schema::hasColumn('facturas', 'sincronizada_contingencia_en')) {
                    $table->timestamp('sincronizada_contingencia_en')->nullable()->after('motivo_contingencia');
                }

                // Integridad referencial en Notas de Crédito / Débito
                if (!Schema::hasColumn('facturas', 'factura_afectada_numero')) {
                    $table->string('factura_afectada_numero', 50)->nullable()->after('factura_origen_id');
                }
                if (!Schema::hasColumn('facturas', 'factura_afectada_control')) {
                    $table->string('factura_afectada_control', 50)->nullable()->after('factura_afectada_numero');
                }
                if (!Schema::hasColumn('facturas', 'motivo_ajuste_fiscal')) {
                    $table->string('motivo_ajuste_fiscal', 255)->nullable()->after('factura_afectada_control');
                }
            });
        }

        // 2. Ampliar detalles_factura con alícuota suntuaria y discriminación bimoneda por ítem
        if (Schema::hasTable('detalles_factura')) {
            Schema::table('detalles_factura', function (Blueprint $table) {
                if (!Schema::hasColumn('detalles_factura', 'es_suntuario')) {
                    $table->boolean('es_suntuario')->default(false)->after('alicuota_iva');
                }
                if (!Schema::hasColumn('detalles_factura', 'alicuota_adicional_suntuario')) {
                    $table->decimal('alicuota_adicional_suntuario', 5, 2)->default(0.00)->after('es_suntuario');
                }
                if (!Schema::hasColumn('detalles_factura', 'monto_iva_suntuario')) {
                    $table->decimal('monto_iva_suntuario', 18, 2)->default(0.00)->after('alicuota_adicional_suntuario');
                }
                if (!Schema::hasColumn('detalles_factura', 'subtotal_ref')) {
                    $table->decimal('subtotal_ref', 18, 2)->default(0.00)->after('subtotal');
                }
                if (!Schema::hasColumn('detalles_factura', 'total_ref')) {
                    $table->decimal('total_ref', 18, 2)->default(0.00)->after('total');
                }
            });
        }

        // 3. Blindaje anti-duplicados y clasificación de divisas en pagos_factura
        if (Schema::hasTable('pagos_factura')) {
            Schema::table('pagos_factura', function (Blueprint $table) {
                if (!Schema::hasColumn('pagos_factura', 'es_divisa')) {
                    $table->boolean('es_divisa')->default(false)->after('monto_equivalente_base');
                }
                if (!Schema::hasColumn('pagos_factura', 'genera_igtf')) {
                    $table->boolean('genera_igtf')->default(false)->after('es_divisa');
                }
                if (!Schema::hasColumn('pagos_factura', 'monto_igtf_percibido_base')) {
                    $table->decimal('monto_igtf_percibido_base', 18, 2)->default(0.00)->after('genera_igtf');
                }
                if (!Schema::hasColumn('pagos_factura', 'monto_igtf_percibido_ref')) {
                    $table->decimal('monto_igtf_percibido_ref', 18, 2)->default(0.00)->after('monto_igtf_percibido_base');
                }
            });
        }
    }

    /**
     * Revertir las migraciones.
     */
    public function down(): void
    {
        if (Schema::hasTable('pagos_factura')) {
            Schema::table('pagos_factura', function (Blueprint $table) {
                $columnas = ['es_divisa', 'genera_igtf', 'monto_igtf_percibido_base', 'monto_igtf_percibido_ref'];
                foreach ($columnas as $col) {
                    if (Schema::hasColumn('pagos_factura', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('detalles_factura')) {
            Schema::table('detalles_factura', function (Blueprint $table) {
                $columnas = ['es_suntuario', 'alicuota_adicional_suntuario', 'monto_iva_suntuario', 'subtotal_ref', 'total_ref'];
                foreach ($columnas as $col) {
                    if (Schema::hasColumn('detalles_factura', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('facturas')) {
            Schema::table('facturas', function (Blueprint $table) {
                $columnas = [
                    'aplica_igtf', 'porcentaje_igtf', 'base_igtf_base', 'monto_igtf_base', 'base_igtf_ref', 'monto_igtf_ref',
                    'base_imponible_suntuaria', 'impuesto_suntuario',
                    'codigo_seguridad_qr', 'hash_fiscal_digital', 'estado_imprenta_digital',
                    'es_contingencia', 'motivo_contingencia', 'sincronizada_contingencia_en',
                    'factura_afectada_numero', 'factura_afectada_control', 'motivo_ajuste_fiscal'
                ];
                foreach ($columnas as $col) {
                    if (Schema::hasColumn('facturas', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
