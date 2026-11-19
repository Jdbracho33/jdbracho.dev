<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar las migraciones del Módulo de Control de Inventario y Almacén.
     */
    public function up(): void
    {
        // 1. Unidades de Medida y Factores de Conversión
        Schema::create('unidades_medida', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 60);                  // Ej: Unidad, Caja x 12, Bulto x 24, Kilogramo
            $table->string('abreviatura', 10)->unique();   // Ej: UND, CJ12, BL24, KG
            $table->decimal('factor_conversion_base', 12, 4)->default(1.0000); // Respecto a la unidad mínima
            $table->boolean('es_unidad_base')->default(false);
            $table->timestamps();
        });

        // 2. Categorías de Productos
        Schema::create('categorias', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 100);
            $table->text('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 3. Depósitos / Almacenes Físicos
        Schema::create('depositos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->string('nombre', 100);
            $table->string('ubicacion', 200)->nullable();
            $table->boolean('es_principal')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 4. Catálogo Maestro de Productos
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_barras', 60)->nullable()->unique()->index();
            $table->string('codigo_interno', 50)->unique()->index();
            $table->string('nombre', 180);
            $table->text('descripcion')->nullable();
            $table->foreignId('categoria_id')->constrained('categorias');
            $table->foreignId('unidad_medida_id')->constrained('unidades_medida');
            $table->enum('tipo_costeo', ['PROMEDIO', 'ULTIMO'])->default('PROMEDIO');
            $table->decimal('costo_promedio', 18, 4)->default(0);
            $table->decimal('ultimo_costo', 18, 4)->default(0);
            $table->decimal('precio_venta_base', 18, 4)->default(0); // Precio en moneda de referencia (USD o local)
            $table->decimal('alicuota_iva', 5, 2)->default(16.00);   // 16.00%, 8.00%, 0.00%
            $table->decimal('stock_minimo', 14, 2)->default(5);
            $table->decimal('stock_maximo', 14, 2)->default(200);
            $table->string('imagen_url', 255)->nullable();
            $table->string('cuenta_inventario_codigo', 40)->nullable();
            $table->string('cuenta_costo_codigo', 40)->nullable();
            $table->string('cuenta_venta_codigo', 40)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 5. Existencias por Depósito (Multialmacén)
        Schema::create('inventario_depositos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->foreignId('deposito_id')->constrained('depositos')->cascadeOnDelete();
            $table->decimal('cantidad_disponible', 14, 4)->default(0);
            $table->decimal('cantidad_reservada', 14, 4)->default(0);
            $table->timestamps();

            $table->unique(['producto_id', 'deposito_id']);
        });

        // 6. Cabecera de Movimientos de Inventario (Kárdex y Auditoría)
        Schema::create('movimientos_inventario', function (Blueprint $table) {
            $table->id();
            $table->string('correlativo', 40)->unique();
            $table->enum('tipo_movimiento', ['ENTRADA', 'SALIDA', 'TRASLADO', 'MERMA', 'AJUSTE']);
            $table->foreignId('deposito_origen_id')->nullable()->constrained('depositos');
            $table->foreignId('deposito_destino_id')->nullable()->constrained('depositos');
            $table->string('documento_tipo', 50)->nullable(); // VENTA, COMPRA, TRASLADO_INTERNO
            $table->unsignedBigInteger('documento_id')->nullable();
            $table->string('motivo', 255);
            $table->dateTime('fecha');
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios');
            $table->timestamps();
        });

        // 7. Detalles del Movimiento de Inventario
        Schema::create('detalles_movimiento_inventario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movimiento_inventario_id')->constrained('movimientos_inventario')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos');
            $table->foreignId('unidad_medida_id')->constrained('unidades_medida');
            $table->decimal('cantidad', 14, 4);
            $table->decimal('cantidad_base', 14, 4); // Multiplicada por factor de conversión
            $table->decimal('costo_unitario', 18, 4);
            $table->decimal('subtotal_costo', 18, 4);
            $table->timestamps();
        });
    }

    /**
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('detalles_movimiento_inventario');
        Schema::dropIfExists('movimientos_inventario');
        Schema::dropIfExists('inventario_depositos');
        Schema::dropIfExists('productos');
        Schema::dropIfExists('depositos');
        Schema::dropIfExists('categorias');
        Schema::dropIfExists('unidades_medida');
    }
};
