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
        // 1. Campo es_combo en productos
        if (Schema::hasTable('productos') && !Schema::hasColumn('productos', 'es_combo')) {
            Schema::table('productos', function (Blueprint $table) {
                $table->boolean('es_combo')->default(false)->index()->after('descripcion');
            });
        }

        // 2. Tabla de componentes de combos (producto_combo_items)
        if (!Schema::hasTable('producto_combo_items')) {
            Schema::create('producto_combo_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('producto_combo_id')->constrained('productos')->cascadeOnDelete();
                $table->foreignId('producto_componente_id')->constrained('productos')->restrictOnDelete();
                $table->decimal('cantidad', 14, 4)->default(1.0000);
                $table->timestamps();

                $table->unique(['producto_combo_id', 'producto_componente_id'], 'combo_item_unico');
            });
        }

        // 3. Tabla producto_presentaciones (crear o ampliar si ya existe)
        if (!Schema::hasTable('producto_presentaciones')) {
            Schema::create('producto_presentaciones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
                $table->foreignId('unidad_medida_id')->nullable()->constrained('unidades_medida')->nullOnDelete();
                $table->string('nombre', 80);
                $table->string('nombre_presentacion', 80)->nullable();
                $table->string('codigo_barras', 60)->nullable()->unique();
                $table->decimal('unidades_por_paquete', 14, 4)->default(1.0000);
                $table->decimal('factor_conversion', 14, 4)->default(1.0000);
                $table->decimal('precio_paquete_usd', 14, 4)->default(0.0000);
                $table->decimal('precio_unitario_usd', 14, 4)->default(0.0000);
                $table->decimal('precio_venta_sugerido', 14, 4)->default(0.0000);
                $table->boolean('es_principal')->default(false);
                $table->boolean('activo')->default(true);
                $table->timestamps();

                $table->index(['producto_id', 'activo'], 'prod_pres_idx');
            });
        } else {
            Schema::table('producto_presentaciones', function (Blueprint $table) {
                if (!Schema::hasColumn('producto_presentaciones', 'nombre')) {
                    $table->string('nombre', 80)->nullable()->after('unidad_medida_id');
                }
                if (!Schema::hasColumn('producto_presentaciones', 'unidades_por_paquete')) {
                    $table->decimal('unidades_por_paquete', 14, 4)->default(1.0000)->after('codigo_barras');
                }
                if (!Schema::hasColumn('producto_presentaciones', 'precio_paquete_usd')) {
                    $table->decimal('precio_paquete_usd', 14, 4)->default(0.0000)->after('factor_conversion');
                }
                if (!Schema::hasColumn('producto_presentaciones', 'precio_unitario_usd')) {
                    $table->decimal('precio_unitario_usd', 14, 4)->default(0.0000)->after('precio_paquete_usd');
                }
                if (!Schema::hasColumn('producto_presentaciones', 'es_principal')) {
                    $table->boolean('es_principal')->default(false)->after('precio_unitario_usd');
                }
            });
        }

        // 4. Ampliar detalles_factura con soporte para presentación mayorista y combos
        if (Schema::hasTable('detalles_factura')) {
            Schema::table('detalles_factura', function (Blueprint $table) {
                if (!Schema::hasColumn('detalles_factura', 'producto_presentacion_id')) {
                    $table->foreignId('producto_presentacion_id')->nullable()->after('producto_id')->constrained('producto_presentaciones')->nullOnDelete();
                }
                if (!Schema::hasColumn('detalles_factura', 'es_venta_mayor')) {
                    $table->boolean('es_venta_mayor')->default(false)->after('factor_conversion');
                }
                if (!Schema::hasColumn('detalles_factura', 'es_combo')) {
                    $table->boolean('es_combo')->default(false)->after('es_venta_mayor');
                }
            });
        }

        // 5. Ampliar detalles_cotizacion con soporte para presentación mayorista y combos
        if (Schema::hasTable('detalles_cotizacion')) {
            Schema::table('detalles_cotizacion', function (Blueprint $table) {
                if (!Schema::hasColumn('detalles_cotizacion', 'producto_presentacion_id')) {
                    $table->foreignId('producto_presentacion_id')->nullable()->after('producto_id')->constrained('producto_presentaciones')->nullOnDelete();
                }
                if (!Schema::hasColumn('detalles_cotizacion', 'es_venta_mayor')) {
                    $table->boolean('es_venta_mayor')->default(false)->after('factor_conversion');
                }
                if (!Schema::hasColumn('detalles_cotizacion', 'es_combo')) {
                    $table->boolean('es_combo')->default(false)->after('es_venta_mayor');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $isSqlite = DB::getDriverName() === 'sqlite';

        if (Schema::hasTable('detalles_cotizacion')) {
            Schema::table('detalles_cotizacion', function (Blueprint $table) use ($isSqlite) {
                if (Schema::hasColumn('detalles_cotizacion', 'producto_presentacion_id')) {
                    if (!$isSqlite) $table->dropForeign(['producto_presentacion_id']);
                    $table->dropColumn(['producto_presentacion_id', 'es_venta_mayor', 'es_combo']);
                }
            });
        }

        if (Schema::hasTable('detalles_factura')) {
            Schema::table('detalles_factura', function (Blueprint $table) use ($isSqlite) {
                if (Schema::hasColumn('detalles_factura', 'producto_presentacion_id')) {
                    if (!$isSqlite) $table->dropForeign(['producto_presentacion_id']);
                    $table->dropColumn(['producto_presentacion_id', 'es_venta_mayor', 'es_combo']);
                }
            });
        }

        Schema::dropIfExists('producto_combo_items');

        if (Schema::hasTable('producto_presentaciones')) {
            Schema::table('producto_presentaciones', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('producto_presentaciones', 'nombre')) $cols[] = 'nombre';
                if (Schema::hasColumn('producto_presentaciones', 'unidades_por_paquete')) $cols[] = 'unidades_por_paquete';
                if (Schema::hasColumn('producto_presentaciones', 'precio_paquete_usd')) $cols[] = 'precio_paquete_usd';
                if (Schema::hasColumn('producto_presentaciones', 'precio_unitario_usd')) $cols[] = 'precio_unitario_usd';
                if (Schema::hasColumn('producto_presentaciones', 'es_principal')) $cols[] = 'es_principal';
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
