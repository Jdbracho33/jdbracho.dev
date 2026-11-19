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
        // 1. Ampliar configuracion_sistema con el selector de Rubro y Gastronomía
        if (Schema::hasTable('configuracion_sistema')) {
            Schema::table('configuracion_sistema', function (Blueprint $table) {
                if (!Schema::hasColumn('configuracion_sistema', 'modo_operacion')) {
                    $table->string('modo_operacion', 30)->default('COMERCIO')->after('auto_actualizar_tasa');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'porcentaje_servicio')) {
                    $table->decimal('porcentaje_servicio', 5, 2)->default(10.00)->after('modo_operacion');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'cobrar_servicio_por_defecto')) {
                    $table->boolean('cobrar_servicio_por_defecto')->default(false)->after('porcentaje_servicio');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'imprimir_comanda_cocina')) {
                    $table->boolean('imprimir_comanda_cocina')->default(true)->after('cobrar_servicio_por_defecto');
                }
            });
        }

        // 2. Extender tabla de productos con tipo gastronómico, estación y unidad de receta
        if (Schema::hasTable('productos')) {
            Schema::table('productos', function (Blueprint $table) {
                if (!Schema::hasColumn('productos', 'tipo_producto')) {
                    $table->string('tipo_producto', 30)->default('SIMPLE')->index()->after('es_combo');
                }
                if (!Schema::hasColumn('productos', 'estacion_preparacion')) {
                    $table->string('estacion_preparacion', 30)->default('NINGUNA')->index()->after('tipo_producto');
                }
                if (!Schema::hasColumn('productos', 'unidad_receta')) {
                    $table->string('unidad_receta', 30)->default('UNIDAD')->after('estacion_preparacion');
                }
            });
        }

        // 3. Crear tabla de recetas / escandallo (producto_recetas)
        if (!Schema::hasTable('producto_recetas')) {
            Schema::create('producto_recetas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('producto_padre_id')->constrained('productos')->cascadeOnDelete();
                $table->foreignId('insumo_id')->constrained('productos')->restrictOnDelete();
                $table->decimal('cantidad_requerida', 14, 4);
                $table->decimal('merma_porcentaje', 5, 2)->default(0.00);
                $table->timestamps();

                $table->unique(['producto_padre_id', 'insumo_id'], 'uk_receta_padre_insumo');
                $table->index('producto_padre_id', 'idx_receta_padre');
                $table->index('insumo_id', 'idx_receta_insumo');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('producto_recetas');

        if (Schema::hasTable('productos')) {
            Schema::table('productos', function (Blueprint $table) {
                $columnas = array_filter(['tipo_producto', 'estacion_preparacion', 'unidad_receta'], fn($c) => Schema::hasColumn('productos', $c));
                if (!empty($columnas)) {
                    $table->dropColumn($columnas);
                }
            });
        }

        if (Schema::hasTable('configuracion_sistema')) {
            Schema::table('configuracion_sistema', function (Blueprint $table) {
                $columnas = array_filter(['modo_operacion', 'porcentaje_servicio', 'cobrar_servicio_por_defecto', 'imprimir_comanda_cocina'], fn($c) => Schema::hasColumn('configuracion_sistema', $c));
                if (!empty($columnas)) {
                    $table->dropColumn($columnas);
                }
            });
        }
    }
};
