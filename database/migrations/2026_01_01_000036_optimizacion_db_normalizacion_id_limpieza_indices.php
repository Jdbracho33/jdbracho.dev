<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * MINIMIZACIÓN DE BASE DE DATOS, NORMALIZACIÓN POR ID, LIMPIEZA DE ÍNDICES Y INTEGRIDAD MULTI-MOTOR.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        // 1. Normalización de Pagos y Abonos: Eliminar redundancia 'moneda' y asegurar 'moneda_id'
        if (Schema::hasTable('abonos_cuentas_por_cobrar')) {
            // Asegurar que moneda_id esté poblado antes de retirar la columna de texto
            try {
                if (Schema::hasColumn('abonos_cuentas_por_cobrar', 'moneda_id') && Schema::hasTable('monedas')) {
                    $monedaBaseId = DB::table('monedas')->where('es_moneda_base', true)->value('id') ?? 1;
                    DB::table('abonos_cuentas_por_cobrar')
                        ->whereNull('moneda_id')
                        ->update(['moneda_id' => $monedaBaseId]);
                }
            } catch (\Throwable $e) {}

            if (Schema::hasColumn('abonos_cuentas_por_cobrar', 'moneda')) {
                try {
                    Schema::table('abonos_cuentas_por_cobrar', function (Blueprint $table) {
                        $table->dropColumn('moneda');
                    });
                } catch (\Throwable $e) {}
            }
        }

        if (Schema::hasTable('abonos_cuentas_por_pagar')) {
            try {
                if (Schema::hasColumn('abonos_cuentas_por_pagar', 'moneda_id') && Schema::hasTable('monedas')) {
                    $monedaBaseId = DB::table('monedas')->where('es_moneda_base', true)->value('id') ?? 1;
                    DB::table('abonos_cuentas_por_pagar')
                        ->whereNull('moneda_id')
                        ->update(['moneda_id' => $monedaBaseId]);
                }
            } catch (\Throwable $e) {}

            if (Schema::hasColumn('abonos_cuentas_por_pagar', 'moneda')) {
                try {
                    Schema::table('abonos_cuentas_por_pagar', function (Blueprint $table) {
                        $table->dropColumn('moneda');
                    });
                } catch (\Throwable $e) {}
            }
        }

        // 2. Normalización de Compras: estado_id (TINYINT UNSIGNED)
        if (Schema::hasTable('compras')) {
            Schema::table('compras', function (Blueprint $table) {
                if (!Schema::hasColumn('compras', 'estado_id')) {
                    $table->unsignedTinyInteger('estado_id')->default(1)->after('estado')->index('compras_estado_id_idx');
                }
            });

            try {
                DB::table('compras')->where('estado', 'PAGADA')->update(['estado_id' => 1]);
                DB::table('compras')->where('estado', 'PENDIENTE')->update(['estado_id' => 2]);
                DB::table('compras')->where('estado', 'ANULADA')->update(['estado_id' => 3]);
            } catch (\Throwable $e) {}
        }

        // 3. Normalización y optimización de Movimientos de Inventario (deposito_id, producto_id)
        if (Schema::hasTable('movimientos_inventario')) {
            Schema::table('movimientos_inventario', function (Blueprint $table) {
                if (!Schema::hasColumn('movimientos_inventario', 'deposito_id')) {
                    $table->unsignedBigInteger('deposito_id')->nullable()->after('tipo_movimiento_id');
                }
                if (!Schema::hasColumn('movimientos_inventario', 'producto_id')) {
                    $table->unsignedBigInteger('producto_id')->nullable()->after('deposito_id');
                }
            });

            // Poblar deposito_id a partir de deposito_origen_id o deposito_destino_id
            try {
                DB::table('movimientos_inventario')
                    ->whereNull('deposito_id')
                    ->update([
                        'deposito_id' => DB::raw('COALESCE(deposito_origen_id, deposito_destino_id)')
                    ]);
            } catch (\Throwable $e) {}

            // Poblar producto_id a partir de detalles_movimiento_inventario si existen (Multi-Motor: MySQL, PostgreSQL, SQLite)
            try {
                if (Schema::hasTable('detalles_movimiento_inventario')) {
                    if ($driver === 'pgsql') {
                        DB::statement("
                            UPDATE movimientos_inventario
                            SET producto_id = d.producto_id
                            FROM detalles_movimiento_inventario d
                            WHERE d.movimiento_inventario_id = movimientos_inventario.id
                              AND movimientos_inventario.producto_id IS NULL
                        ");
                    } elseif ($driver === 'sqlite') {
                        DB::statement("
                            UPDATE movimientos_inventario
                            SET producto_id = (
                                SELECT d.producto_id
                                FROM detalles_movimiento_inventario d
                                WHERE d.movimiento_inventario_id = movimientos_inventario.id
                                LIMIT 1
                            )
                            WHERE producto_id IS NULL
                              AND EXISTS (
                                SELECT 1
                                FROM detalles_movimiento_inventario d
                                WHERE d.movimiento_inventario_id = movimientos_inventario.id
                            )
                        ");
                    } else {
                        // MySQL / MariaDB
                        DB::statement("
                            UPDATE movimientos_inventario m
                            JOIN detalles_movimiento_inventario d ON d.movimiento_inventario_id = m.id
                            SET m.producto_id = d.producto_id
                            WHERE m.producto_id IS NULL
                        ");
                    }
                }
            } catch (\Throwable $e) {}

            // Crear índice compuesto estratégico: movimientos_inventario(deposito_id, producto_id, created_at)
            try {
                Schema::table('movimientos_inventario', function (Blueprint $table) {
                    $table->index(['deposito_id', 'producto_id', 'created_at'], 'mov_inv_dep_prod_fecha_idx');
                });
            } catch (\Throwable $e) {}
        }

        // 4. Limpieza de Índices Redundantes (Duplicados con prefijo izquierdo ya cubierto)
        // Solo eliminamos índices simples cuando el índice compuesto tiene esa columna en primer orden
        $indicesRedundantes = [
            'audit_logs' => 'audit_logs_modelo_index', // Cubierto por idx_audit_logs_modelo_registro (modelo, registro_id)
            'bitacoras_auditoria' => 'bitacoras_auditoria_modulo_id_index', // Cubierto por bitacora_mod_fecha_idx (modulo_id, created_at)
            'correlativos_fiscales' => 'correlativos_fiscales_tipo_documento_index', // Cubierto por correlativo_doc_caja_idx (tipo_documento, caja_id, activo)
            'facturas' => 'facturas_fecha_emision_index', // Cubierto por fac_fecha_estado_idx (fecha_emision, estado)
            'periodos_fiscales' => 'periodos_fiscales_anio_index', // Cubierto por uq_periodos_fiscales_anio_mes (anio, mes)
            'producto_recetas' => 'idx_receta_padre', // Cubierto por uk_receta_padre_insumo (producto_padre_id, producto_insumo_id)
            'tasas_cambio' => 'tasas_cambio_moneda_origen_id_index', // Cubierto por tasas_origen_destino_activa_idx (moneda_origen_id, ...)
        ];

        foreach ($indicesRedundantes as $tabla => $indice) {
            if (Schema::hasTable($tabla)) {
                try {
                    Schema::table($tabla, function (Blueprint $table) use ($indice) {
                        $table->dropIndex($indice);
                    });
                } catch (\Throwable $e) {
                    // Si el índice no existe o el motor no lo permite, ignorar de forma segura
                }
            }
        }

        // 5. Verificación y consolidación de índices cubrientes requeridos (Idempotente multi-motor)
        $schemaManager = Schema::getConnection()->getSchemaBuilder();

        if (Schema::hasTable('detalles_factura')) {
            try {
                $indices = collect($schemaManager->getIndexes('detalles_factura'))->pluck('name')->all();
                if (!in_array('det_fac_prod_idx', $indices, true)) {
                    Schema::table('detalles_factura', function (Blueprint $table) {
                        $table->index(['factura_id', 'producto_id'], 'det_fac_prod_idx');
                    });
                }
            } catch (\Throwable $e) {}
        }

        if (Schema::hasTable('facturas')) {
            try {
                $indices = collect($schemaManager->getIndexes('facturas'))->pluck('name')->all();
                if (!in_array('fac_dep_est_fecha_idx', $indices, true)) {
                    Schema::table('facturas', function (Blueprint $table) {
                        $table->index(['deposito_id', 'estado', 'fecha_emision'], 'fac_dep_est_fecha_idx');
                    });
                }
            } catch (\Throwable $e) {}
        }

        if (Schema::hasTable('asientos_detalles')) {
            try {
                $indices = collect($schemaManager->getIndexes('asientos_detalles'))->pluck('name')->all();
                if (!in_array('asiento_cta_comp_idx', $indices, true)) {
                    Schema::table('asientos_detalles', function (Blueprint $table) {
                        $table->index(['cuenta_contable_id', 'comprobante_diario_id'], 'asiento_cta_comp_idx');
                    });
                }
            } catch (\Throwable $e) {}
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('abonos_cuentas_por_cobrar')) {
            Schema::table('abonos_cuentas_por_cobrar', function (Blueprint $table) {
                if (!Schema::hasColumn('abonos_cuentas_por_cobrar', 'moneda')) {
                    $table->string('moneda', 10)->nullable()->after('moneda_id');
                }
            });
        }

        if (Schema::hasTable('abonos_cuentas_por_pagar')) {
            Schema::table('abonos_cuentas_por_pagar', function (Blueprint $table) {
                if (!Schema::hasColumn('abonos_cuentas_por_pagar', 'moneda')) {
                    $table->string('moneda', 10)->nullable()->after('moneda_id');
                }
            });
        }

        if (Schema::hasTable('compras') && Schema::hasColumn('compras', 'estado_id')) {
            try {
                Schema::table('compras', function (Blueprint $table) {
                    $table->dropIndex('compras_estado_id_idx');
                    $table->dropColumn('estado_id');
                });
            } catch (\Throwable $e) {}
        }

        if (Schema::hasTable('movimientos_inventario')) {
            try {
                Schema::table('movimientos_inventario', function (Blueprint $table) {
                    $table->dropIndex('mov_inv_dep_prod_fecha_idx');
                    if (Schema::hasColumn('movimientos_inventario', 'deposito_id')) {
                        $table->dropColumn('deposito_id');
                    }
                    if (Schema::hasColumn('movimientos_inventario', 'producto_id')) {
                        $table->dropColumn('producto_id');
                    }
                });
            } catch (\Throwable $e) {}
        }
    }
};
