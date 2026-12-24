<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuracion_sitio', function (Blueprint $table): void {
            $table->boolean('paypal_habilitado')->default(false);
            $table->string('paypal_modo', 16)->default('sandbox');
            $table->string('paypal_client_id', 255)->nullable();
            $table->text('paypal_client_secret')->nullable();
            $table->string('paypal_moneda', 10)->default('USD');
            $table->boolean('paypal_tarjetas_habilitadas')->default(true);
            $table->boolean('donaciones_habilitadas')->default(true);
            $table->string('donaciones_titulo', 180)->nullable();
            $table->text('donaciones_descripcion')->nullable();
            $table->json('donaciones_montos_json')->nullable();
        });

        Schema::create('pagos', function (Blueprint $table): void {
            $table->id();
            $table->string('referencia_local', 64)->unique();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->foreignId('curso_id')->nullable()->constrained('cursos')->nullOnDelete();
            $table->unsignedTinyInteger('tipo_pago_id'); // 1=Donación, 2=Curso
            $table->unsignedTinyInteger('estado_pago_id')->default(1); // 1=Pendiente, 2=Completado, 3=Fallido, 4=Reembolsado, 5=Cancelado
            $table->string('proveedor', 32)->default('paypal');
            $table->string('metodo_pago', 40)->nullable();
            $table->string('paypal_order_id', 100)->nullable()->unique();
            $table->string('paypal_capture_id', 100)->nullable()->index();
            $table->decimal('monto', 10, 2);
            $table->string('moneda', 10)->default('USD');
            $table->string('pagador_nombre', 160)->nullable();
            $table->string('pagador_correo', 180)->nullable();
            $table->string('pagador_telefono', 40)->nullable();
            $table->string('pagador_pais', 80)->nullable();
            $table->string('pagador_documento', 60)->nullable();
            $table->text('mensaje_donacion')->nullable();
            $table->json('respuesta_proveedor_json')->nullable();
            $table->timestamp('pagado_en')->nullable();
            $table->timestamps();

            $table->index(['tipo_pago_id', 'estado_pago_id', 'created_at'], 'idx_pagos_tipo_estado_fecha');
            $table->index(['usuario_id', 'curso_id', 'estado_pago_id'], 'idx_pagos_usr_curso_estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');

        Schema::table('configuracion_sitio', function (Blueprint $table): void {
            $table->dropColumn([
                'paypal_habilitado',
                'paypal_modo',
                'paypal_client_id',
                'paypal_client_secret',
                'paypal_moneda',
                'paypal_tarjetas_habilitadas',
                'donaciones_habilitadas',
                'donaciones_titulo',
                'donaciones_descripcion',
                'donaciones_montos_json',
            ]);
        });
    }
};
