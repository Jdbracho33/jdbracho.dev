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
        // 1. Lotes de Productos y Control FEFO (First Expired, First Out)
        if (!Schema::hasTable('producto_lotes')) {
            Schema::create('producto_lotes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
                $table->foreignId('deposito_id')->constrained('depositos')->cascadeOnDelete();
                $table->string('numero_lote', 60)->index();
                $table->date('fecha_fabricacion')->nullable();
                $table->date('fecha_vencimiento')->index();
                $table->decimal('cantidad_inicial', 14, 4)->default(0);
                $table->decimal('cantidad_disponible', 14, 4)->default(0);
                $table->decimal('costo_unitario', 18, 4)->default(0);
                $table->string('estado', 20)->default('ACTIVO'); // ACTIVO, POR_VENCER, VENCIDO, AGOTADO
                $table->timestamps();

                $table->unique(['producto_id', 'deposito_id', 'numero_lote']);
            });
        }

        // 2. Seriales / IMEI Únicos para Productos de Tecnología y Repuestos
        if (!Schema::hasTable('producto_seriales')) {
            Schema::create('producto_seriales', function (Blueprint $table) {
                $table->id();
                $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
                $table->foreignId('deposito_id')->nullable()->constrained('depositos')->nullOnDelete();
                $table->string('serial_imei', 100)->unique()->index();
                $table->string('estado', 30)->default('DISPONIBLE'); // DISPONIBLE, FACTURADO, EN_REPARACION, MERMA
                $table->foreignId('factura_id')->nullable()->constrained('facturas')->nullOnDelete();
                $table->timestamp('fecha_ingreso')->useCurrent();
                $table->timestamp('fecha_salida')->nullable();
                $table->text('observaciones')->nullable();
                $table->timestamps();
            });
        }

        // 3. Recetas, Kits y Combos (Descuento automático de materias primas/componentes)
        if (!Schema::hasTable('producto_combos')) {
            Schema::create('producto_combos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('producto_padre_id')->constrained('productos')->cascadeOnDelete();
                $table->foreignId('producto_componente_id')->constrained('productos')->cascadeOnDelete();
                $table->decimal('cantidad_requerida', 14, 4)->default(1.0000);
                $table->timestamps();

                $table->unique(['producto_padre_id', 'producto_componente_id']);
            });
        }

        // 4. Presentaciones y Multi-unidad con códigos de barras alternativos (Bulto, Caja, Display, Unidad)
        if (!Schema::hasTable('producto_presentaciones')) {
            Schema::create('producto_presentaciones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
                $table->foreignId('unidad_medida_id')->constrained('unidades_medida');
                $table->string('nombre_presentacion', 80); // Ej: Caja x 24, Bulto x 12
                $table->string('codigo_barras', 60)->unique()->index();
                $table->decimal('factor_conversion', 12, 4)->default(1.0000); // Unidades contenidas
                $table->decimal('precio_venta_sugerido', 18, 4)->default(0.00);
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }

        // 5. Traslados Multi-Sucursal con Almacén Virtual "En Tránsito"
        if (!Schema::hasTable('traslados_mercancia')) {
            Schema::create('traslados_mercancia', function (Blueprint $table) {
                $table->id();
                $table->string('numero_guia', 40)->unique();
                $table->foreignId('deposito_origen_id')->constrained('depositos');
                $table->foreignId('deposito_destino_id')->constrained('depositos');
                $table->string('estado', 30)->default('EN_TRANSITO'); // EN_TRANSITO, RECIBIDO, ANULADO, DISCREPANCIA
                $table->dateTime('fecha_despacho');
                $table->dateTime('fecha_recepcion')->nullable();
                $table->foreignId('usuario_despacho_id')->constrained('usuarios');
                $table->foreignId('usuario_recepcion_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->text('motivo')->nullable();
                $table->text('observaciones_recepcion')->nullable();
                $table->timestamps();
            });

            Schema::create('detalles_traslado_mercancia', function (Blueprint $table) {
                $table->id();
                $table->foreignId('traslado_mercancia_id')->constrained('traslados_mercancia')->cascadeOnDelete();
                $table->foreignId('producto_id')->constrained('productos');
                $table->decimal('cantidad_despachada', 14, 4);
                $table->decimal('cantidad_recibida', 14, 4)->default(0);
                $table->decimal('costo_unitario', 18, 4)->default(0);
                $table->timestamps();
            });
        }

        // 6. Toma de Inventario Cíclico Móvil y Acta de Diferencias
        if (!Schema::hasTable('tomas_inventario')) {
            Schema::create('tomas_inventario', function (Blueprint $table) {
                $table->id();
                $table->string('codigo_conteo', 40)->unique();
                $table->foreignId('deposito_id')->constrained('depositos');
                $table->string('descripcion', 180);
                $table->dateTime('fecha_inicio');
                $table->dateTime('fecha_cierre')->nullable();
                $table->string('estado', 20)->default('EN_PROCESO'); // EN_PROCESO, AJUSTADO, CANCELADO
                $table->foreignId('usuario_id')->constrained('usuarios');
                $table->text('observaciones')->nullable();
                $table->timestamps();
            });

            Schema::create('detalles_toma_inventario', function (Blueprint $table) {
                $table->id();
                $table->foreignId('toma_inventario_id')->constrained('tomas_inventario')->cascadeOnDelete();
                $table->foreignId('producto_id')->constrained('productos');
                $table->decimal('stock_teorico', 14, 4)->default(0);
                $table->decimal('conteo_fisico', 14, 4)->default(0);
                $table->decimal('diferencia', 14, 4)->default(0); // conteo_fisico - stock_teorico
                $table->decimal('costo_unitario', 18, 4)->default(0);
                $table->decimal('impacto_financiero', 18, 2)->default(0);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detalles_toma_inventario');
        Schema::dropIfExists('tomas_inventario');
        Schema::dropIfExists('detalles_traslado_mercancia');
        Schema::dropIfExists('traslados_mercancia');
        Schema::dropIfExists('producto_presentaciones');
        Schema::dropIfExists('producto_combos');
        Schema::dropIfExists('producto_seriales');
        Schema::dropIfExists('producto_lotes');
    }
};
