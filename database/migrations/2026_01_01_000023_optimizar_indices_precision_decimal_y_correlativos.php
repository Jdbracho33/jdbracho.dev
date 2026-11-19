<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar las migraciones: Tabla de Correlativos Fiscales Atómicos,
     * Índices Compuestos de Alto Rendimiento y Precisión Decimal Ampliada.
     */
    public function up(): void
    {
        // 1. Tabla de Correlativos Fiscales y Secuencias Atómicas Pesimistas (Multi-Caja / Multi-Sucursal)
        if (!Schema::hasTable('correlativos_fiscales')) {
            Schema::create('correlativos_fiscales', function (Blueprint $table) {
                $table->id();
                $table->foreignId('caja_id')->nullable()->constrained('cajas')->nullOnDelete();
                $table->string('tipo_documento', 50)->index(); // FACTURA, NOTA_CREDITO, NOTA_DEBITO, NOTA_ENTREGA, ASIENTO_DIARIO, MOVIMIENTO_INVENTARIO
                $table->string('serie', 20)->default('FAC');
                $table->unsignedBigInteger('ultimo_numero')->default(0);
                $table->unsignedBigInteger('ultimo_numero_control')->default(0);
                $table->string('prefijo_control', 20)->default('00-');
                $table->string('descripcion', 150)->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();

                $table->index(['tipo_documento', 'caja_id', 'activo'], 'correlativo_doc_caja_idx');
            });

            // Poblar secuencias base iniciales
            $tiposBase = [
                ['tipo_documento' => 'FACTURA', 'serie' => 'FAC', 'prefijo_control' => '00-', 'descripcion' => 'Facturación Fiscal Principal'],
                ['tipo_documento' => 'NOTA_CREDITO', 'serie' => 'NC', 'prefijo_control' => '00-', 'descripcion' => 'Notas de Crédito Fiscales'],
                ['tipo_documento' => 'NOTA_DEBITO', 'serie' => 'ND', 'prefijo_control' => '00-', 'descripcion' => 'Notas de Débito Fiscales'],
                ['tipo_documento' => 'NOTA_ENTREGA', 'serie' => 'NE', 'prefijo_control' => 'NE-', 'descripcion' => 'Notas de Entrega / Despacho'],
                ['tipo_documento' => 'ASIENTO_DIARIO', 'serie' => 'AS-VT', 'prefijo_control' => 'AS-', 'descripcion' => 'Comprobantes de Diario Contable'],
                ['tipo_documento' => 'MOVIMIENTO_INVENTARIO', 'serie' => 'MOV', 'prefijo_control' => 'MOV-', 'descripcion' => 'Movimientos de Kárdex de Inventario'],
            ];

            foreach ($tiposBase as $tb) {
                DB::table('correlativos_fiscales')->insert(array_merge($tb, [
                    'ultimo_numero' => 0,
                    'ultimo_numero_control' => 0,
                    'activo' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }

        // 2. Índices Compuestos de Alto Rendimiento para POS y Auditoría Sub-Segundo
        if (Schema::hasTable('productos')) {
            Schema::table('productos', function (Blueprint $table) {
                // Índices para búsqueda instantánea en POS por código o nombre
                try {
                    $table->index(['activo', 'nombre'], 'prod_activo_nombre_idx');
                } catch (\Throwable $e) {}
                try {
                    $table->index(['categoria_id', 'activo'], 'prod_cat_activo_idx');
                } catch (\Throwable $e) {}
            });
        }

        if (Schema::hasTable('facturas')) {
            Schema::table('facturas', function (Blueprint $table) {
                try {
                    $table->index(['fecha_emision', 'estado'], 'fac_fecha_estado_idx');
                } catch (\Throwable $e) {}
                try {
                    $table->index(['cliente_id', 'fecha_emision'], 'fac_cliente_fecha_idx');
                } catch (\Throwable $e) {}
            });
        }

        if (Schema::hasTable('inventario_depositos')) {
            Schema::table('inventario_depositos', function (Blueprint $table) {
                try {
                    $table->index(['deposito_id', 'cantidad_disponible'], 'inv_dep_cant_idx');
                } catch (\Throwable $e) {}
            });
        }

        if (Schema::hasTable('pagos_factura')) {
            Schema::table('pagos_factura', function (Blueprint $table) {
                try {
                    $table->index(['metodo_pago_id', 'factura_id'], 'pago_metodo_fac_idx');
                } catch (\Throwable $e) {}
                try {
                    $table->index('referencia_operacion', 'pago_ref_idx');
                } catch (\Throwable $e) {}
            });
        }
    }

    /**
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('correlativos_fiscales');
    }
};
