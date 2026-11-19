<?php

use App\Enums\CondicionPagoEnum;
use App\Enums\EstadoCuentaEnum;
use App\Enums\EstadoFacturaEnum;
use App\Enums\ModuloSistemaEnum;
use App\Enums\TipoMovimientoInventarioEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * BLOQUE 5: MINIMIZACIÓN DE BASE DE DATOS, NORMALIZACIÓN POR ID Y OPTIMIZACIÓN DE ÍNDICES.
     */
    public function up(): void
    {
        // 1. Normalización de Auditoría: modulo_id (TINYINT UNSIGNED) e índices
        if (Schema::hasTable('bitacoras_auditoria')) {
            Schema::table('bitacoras_auditoria', function (Blueprint $table) {
                if (!Schema::hasColumn('bitacoras_auditoria', 'modulo_id')) {
                    $table->unsignedTinyInteger('modulo_id')->default(1)->after('usuario_id')->index();
                }
            });

            // Poblar modulo_id según modulo string previo
            try {
                $modulosMapeo = [
                    'SEGURIDAD' => 2, 'AUTH' => 2, 'USUARIOS' => 2, 'ROLES' => 2,
                    'VENTAS' => 3, 'POS' => 3,
                    'FACTURACION' => 4, 'FACTURAS' => 4,
                    'COMPRAS' => 5,
                    'INVENTARIO' => 6, 'PRODUCTOS' => 6, 'KARDEX' => 6,
                    'CONTABILIDAD' => 7, 'LIBROS_FISCALES' => 7,
                    'NOMINA' => 8,
                    'CAJAS' => 9, 'TESORERIA' => 9, 'VENDEDORES' => 9,
                    'PRECIOS' => 10, 'COSTOS' => 10,
                    'CLIENTES' => 11,
                    'PROVEEDORES' => 12,
                    'SUCURSALES' => 13, 'DEPOSITOS' => 13,
                    'COTIZACIONES' => 14,
                ];

                foreach ($modulosMapeo as $nombre => $id) {
                    DB::table('bitacoras_auditoria')
                        ->where('modulo', 'like', "%{$nombre}%")
                        ->update(['modulo_id' => $id]);
                }
            } catch (\Throwable $e) {}

            try {
                Schema::table('bitacoras_auditoria', function (Blueprint $table) {
                    $table->index(['modulo_id', 'created_at'], 'bitacora_mod_fecha_idx');
                });
            } catch (\Throwable $e) {}
        }

        // 2. Normalización de Facturas: condicion_pago_id, estado_id e índices compuestos
        if (Schema::hasTable('facturas')) {
            Schema::table('facturas', function (Blueprint $table) {
                if (!Schema::hasColumn('facturas', 'condicion_pago_id')) {
                    $table->unsignedTinyInteger('condicion_pago_id')->default(1)->after('estado')->index();
                }
                if (!Schema::hasColumn('facturas', 'estado_id')) {
                    $table->unsignedTinyInteger('estado_id')->default(1)->after('estado')->index();
                }
            });

            // Sincronizar estado_id desde el enum textual existente
            try {
                DB::table('facturas')->where('estado', 'PAGADA')->update(['estado_id' => 1]);
                DB::table('facturas')->where('estado', 'ANULADA')->update(['estado_id' => 2]);
                DB::table('facturas')->where('estado', 'PENDIENTE')->update(['estado_id' => 3]);
                DB::table('facturas')->where('estado', 'PARCIAL')->update(['estado_id' => 3]);
                DB::table('facturas')->where('estado', 'CONTINGENCIA')->update(['estado_id' => 4]);
            } catch (\Throwable $e) {}

            try {
                Schema::table('facturas', function (Blueprint $table) {
                    $table->index(['deposito_id', 'estado', 'fecha_emision'], 'fac_dep_est_fecha_idx');
                });
            } catch (\Throwable $e) {}
        }

        // 3. Índice Cubriente en Detalles de Factura
        if (Schema::hasTable('detalles_factura')) {
            try {
                Schema::table('detalles_factura', function (Blueprint $table) {
                    $table->index(['factura_id', 'producto_id'], 'det_fac_prod_idx');
                });
            } catch (\Throwable $e) {}
        }

        // 4. Normalización en Cuentas por Cobrar y Cuentas por Pagar (estado_id)
        if (Schema::hasTable('cuentas_por_cobrar')) {
            Schema::table('cuentas_por_cobrar', function (Blueprint $table) {
                if (!Schema::hasColumn('cuentas_por_cobrar', 'estado_id')) {
                    $table->unsignedTinyInteger('estado_id')->default(1)->after('estado')->index();
                }
            });

            try {
                DB::table('cuentas_por_cobrar')->where('estado', 'PENDIENTE')->update(['estado_id' => 1]);
                DB::table('cuentas_por_cobrar')->where('estado', 'PARCIAL')->update(['estado_id' => 2]);
                DB::table('cuentas_por_cobrar')->where('estado', 'PAGADA')->update(['estado_id' => 3]);
                DB::table('cuentas_por_cobrar')->where('estado', 'VENCIDA')->update(['estado_id' => 4]);
            } catch (\Throwable $e) {}
        }

        if (Schema::hasTable('cuentas_por_pagar')) {
            Schema::table('cuentas_por_pagar', function (Blueprint $table) {
                if (!Schema::hasColumn('cuentas_por_pagar', 'estado_id')) {
                    $table->unsignedTinyInteger('estado_id')->default(1)->after('estado')->index();
                }
            });

            try {
                DB::table('cuentas_por_pagar')->where('estado', 'PENDIENTE')->update(['estado_id' => 1]);
                DB::table('cuentas_por_pagar')->where('estado', 'PARCIAL')->update(['estado_id' => 2]);
                DB::table('cuentas_por_pagar')->where('estado', 'PAGADA')->update(['estado_id' => 3]);
                DB::table('cuentas_por_pagar')->where('estado', 'VENCIDA')->update(['estado_id' => 4]);
            } catch (\Throwable $e) {}
        }

        // 5. Normalización en Movimientos de Inventario (tipo_movimiento_id) e índices
        if (Schema::hasTable('movimientos_inventario')) {
            Schema::table('movimientos_inventario', function (Blueprint $table) {
                if (!Schema::hasColumn('movimientos_inventario', 'tipo_movimiento_id')) {
                    $table->unsignedTinyInteger('tipo_movimiento_id')->default(1)->after('tipo_movimiento')->index();
                }
            });

            try {
                DB::table('movimientos_inventario')->where('tipo_movimiento', 'ENTRADA')->update(['tipo_movimiento_id' => 1]);
                DB::table('movimientos_inventario')->where('tipo_movimiento', 'SALIDA')->update(['tipo_movimiento_id' => 2]);
                DB::table('movimientos_inventario')->where('tipo_movimiento', 'TRASLADO')->update(['tipo_movimiento_id' => 5]);
                DB::table('movimientos_inventario')->where('tipo_movimiento', 'AJUSTE')->update(['tipo_movimiento_id' => 6]);
                DB::table('movimientos_inventario')->where('tipo_movimiento', 'MERMA')->update(['tipo_movimiento_id' => 6]);
            } catch (\Throwable $e) {}

            try {
                Schema::table('movimientos_inventario', function (Blueprint $table) {
                    $table->index(['deposito_origen_id', 'created_at'], 'mov_inv_dep_fecha_idx');
                });
            } catch (\Throwable $e) {}
        }

        // 6. Índice Compuesto en Asientos Detalles de Contabilidad
        if (Schema::hasTable('asientos_detalles')) {
            try {
                Schema::table('asientos_detalles', function (Blueprint $table) {
                    $table->index(['cuenta_contable_id', 'comprobante_diario_id'], 'asiento_cta_comp_idx');
                });
            } catch (\Throwable $e) {}
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Operaciones de reversión no destructivas
    }
};
