<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Añadir columna rendimiento_porciones a productos
        if (Schema::hasTable('productos')) {
            Schema::table('productos', function (Blueprint $table) {
                if (!Schema::hasColumn('productos', 'rendimiento_porciones')) {
                    $table->decimal('rendimiento_porciones', 10, 2)->default(1.00)->after('unidad_receta');
                }
            });
        }

        // 2. Crear tabla producciones_cocina
        if (!Schema::hasTable('producciones_cocina')) {
            Schema::create('producciones_cocina', function (Blueprint $table) {
                $table->id();
                $table->string('correlativo', 50)->unique();
                $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
                $table->foreignId('deposito_id')->constrained('depositos')->restrictOnDelete();
                $table->foreignId('cocinero_id')->constrained('usuarios')->restrictOnDelete();
                $table->decimal('porciones_producidas', 10, 2);
                $table->decimal('costo_total', 14, 4)->default(0.0000);
                $table->decimal('costo_unitario', 14, 4)->default(0.0000);
                $table->dateTime('fecha');
                $table->text('observaciones')->nullable();
                $table->timestamps();

                $table->index('producto_id', 'idx_prod_cocina_producto');
                $table->index('deposito_id', 'idx_prod_cocina_deposito');
                $table->index('cocinero_id', 'idx_prod_cocina_cocinero');
                $table->index('fecha', 'idx_prod_cocina_fecha');
            });
        }

        // 3. Crear tabla detalles_produccion_cocina
        if (!Schema::hasTable('detalles_produccion_cocina')) {
            Schema::create('detalles_produccion_cocina', function (Blueprint $table) {
                $table->id();
                $table->foreignId('produccion_cocina_id')->constrained('producciones_cocina')->cascadeOnDelete();
                $table->foreignId('insumo_id')->constrained('productos')->restrictOnDelete();
                $table->decimal('cantidad_sugerida', 14, 4);
                $table->decimal('cantidad_consumida', 14, 4);
                $table->decimal('costo_unitario', 14, 4)->default(0.0000);
                $table->decimal('subtotal_costo', 14, 4)->default(0.0000);
                $table->timestamps();

                $table->index('produccion_cocina_id', 'idx_det_prod_cocina');
                $table->index('insumo_id', 'idx_det_prod_insumo');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            if (Schema::hasTable('detalles_produccion_cocina')) {
                Schema::table('detalles_produccion_cocina', function (Blueprint $table) {
                    $table->dropForeign(['produccion_cocina_id']);
                    $table->dropForeign(['insumo_id']);
                });
            }
            if (Schema::hasTable('producciones_cocina')) {
                Schema::table('producciones_cocina', function (Blueprint $table) {
                    $table->dropForeign(['producto_id']);
                    $table->dropForeign(['deposito_id']);
                    $table->dropForeign(['cocinero_id']);
                });
            }
        }

        Schema::dropIfExists('detalles_produccion_cocina');
        Schema::dropIfExists('producciones_cocina');

        if (Schema::hasTable('productos') && Schema::hasColumn('productos', 'rendimiento_porciones')) {
            Schema::table('productos', function (Blueprint $table) {
                $table->dropColumn('rendimiento_porciones');
            });
        }
    }
};
