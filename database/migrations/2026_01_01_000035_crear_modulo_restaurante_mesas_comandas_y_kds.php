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
        // 1. Zonas del Salón (Salón Principal, Terraza, Barra, VIP)
        if (!Schema::hasTable('zonas_salon')) {
            Schema::create('zonas_salon', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 60);
                $table->integer('orden')->default(0);
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }

        // 2. Mesas por Zona
        if (!Schema::hasTable('mesas')) {
            Schema::create('mesas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('zona_id')->constrained('zonas_salon')->cascadeOnDelete();
                $table->string('codigo_nombre', 50); // Ej: "Mesa 01", "Barra 02"
                $table->integer('capacidad')->default(4);
                $table->string('estado', 20)->default('LIBRE'); // LIBRE, OCUPADA, POR_COBRAR, RESERVADA
                $table->integer('posicion_x')->default(0);
                $table->integer('posicion_y')->default(0);
                $table->boolean('activo')->default(true);
                $table->timestamps();

                $table->index('zona_id', 'idx_mesas_zona');
                $table->index('estado', 'idx_mesas_estado');
            });
        }

        // 3. Comandas Gastronómicas (Desacopladas de facturas)
        if (!Schema::hasTable('comandas')) {
            Schema::create('comandas', function (Blueprint $table) {
                $table->id();
                $table->string('numero_comanda', 30)->unique();
                $table->foreignId('mesa_id')->constrained('mesas')->cascadeOnDelete();
                $table->foreignId('mesonero_id')->constrained('usuarios')->restrictOnDelete();
                $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
                $table->integer('comensales')->default(1);
                $table->string('estado', 20)->default('ABIERTA'); // ABIERTA, PRECUENTA, FACTURADA, ANULADA
                $table->foreignId('factura_id')->nullable()->constrained('facturas')->nullOnDelete();
                $table->decimal('subtotal_usd', 12, 4)->default(0.0000);
                $table->decimal('monto_servicio_usd', 12, 4)->default(0.0000);
                $table->decimal('total_usd', 12, 4)->default(0.0000);
                $table->text('observaciones')->nullable();
                $table->timestamp('abierta_at')->nullable();
                $table->timestamp('cerrada_at')->nullable();
                $table->timestamps();

                $table->index('mesa_id', 'idx_comandas_mesa');
                $table->index('mesonero_id', 'idx_comandas_mesonero');
                $table->index('estado', 'idx_comandas_estado');
                $table->index('factura_id', 'idx_comandas_factura');
            });
        }

        // 4. Detalle de Comandas (Ítems, Rondas, Modificadores y Estados de Cocina)
        if (!Schema::hasTable('detalle_comandas')) {
            Schema::create('detalle_comandas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('comanda_id')->constrained('comandas')->cascadeOnDelete();
                $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
                $table->integer('ronda')->default(1);
                $table->decimal('cantidad', 14, 4)->default(1.0000);
                $table->decimal('precio_unitario_usd', 14, 4)->default(0.0000);
                $table->decimal('subtotal_usd', 14, 4)->default(0.0000);
                $table->string('notas_cocina', 255)->nullable(); // Ej: "Sin cebolla", "Término medio"
                $table->string('estacion', 20)->default('COCINA'); // COCINA, BARRA, NINGUNA
                $table->string('estado_preparacion', 20)->default('PENDIENTE'); // PENDIENTE, PREPARANDO, LISTO, ENTREGADO, ANULADO
                $table->timestamp('enviado_cocina_at')->nullable();
                $table->timestamp('listo_at')->nullable();
                $table->timestamps();

                $table->index('comanda_id', 'idx_det_cmd_comanda');
                $table->index('producto_id', 'idx_det_cmd_producto');
                $table->index('estacion', 'idx_det_cmd_estacion');
                $table->index('estado_preparacion', 'idx_det_cmd_estado');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detalle_comandas');
        Schema::dropIfExists('comandas');
        Schema::dropIfExists('mesas');
        Schema::dropIfExists('zonas_salon');
    }
};
