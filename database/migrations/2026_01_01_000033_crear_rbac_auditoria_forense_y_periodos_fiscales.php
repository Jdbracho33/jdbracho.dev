<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecuta las migraciones estructurales para:
     * 1. RBAC Granular (campo pin_autorizacion en usuarios y tabla permiso_usuario).
     * 2. Auditoría Forense Inmutable (tabla audit_logs).
     * 3. Snapshots Históricos Congelados en detalles_factura y detalles_compra.
     * 4. Cierre de Períodos Fiscales (tabla periodos_fiscales).
     */
    public function up(): void
    {
        // 1. RBAC: Campo pin_autorizacion en usuarios
        if (Schema::hasTable('usuarios')) {
            Schema::table('usuarios', function (Blueprint $table) {
                if (!Schema::hasColumn('usuarios', 'pin_autorizacion')) {
                    $table->string('pin_autorizacion', 255)->nullable()->after('password')
                          ->comment('PIN numérico hashed para aprobaciones y overrides de supervisor');
                }
            });
        }

        // 2. RBAC: Tabla permiso_usuario para excepciones individuales de operadores
        if (!Schema::hasTable('permiso_usuario')) {
            Schema::create('permiso_usuario', function (Blueprint $table) {
                $table->id();
                $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
                $table->foreignId('permiso_id')->constrained('permisos')->cascadeOnDelete();
                $table->boolean('concedido')->default(true)
                      ->comment('true: permiso concedido por excepción; false: revocado expresamente');
                $table->timestamps();

                $table->unique(['usuario_id', 'permiso_id'], 'uq_permiso_usuario_excepcion');
            });
        }

        // 3. AUDITORÍA FORENSE: Tabla inmutable audit_logs
        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->foreignId('autorizado_por_id')->nullable()->constrained('usuarios')->nullOnDelete()
                      ->comment('Usuario supervisor que autorizó la operación en caliente');
                $table->string('accion', 60)->index()
                      ->comment('CREACION, MODIFICACION, ELIMINACION, ANULACION, REAPERTURA_PERIODO, OVERRIDE');
                $table->string('modelo', 100)->index();
                $table->unsignedBigInteger('registro_id')->nullable()->index();
                $table->json('valores_anteriores')->nullable();
                $table->json('valores_nuevos')->nullable();
                $table->string('ip', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();

                $table->index(['modelo', 'registro_id'], 'idx_audit_logs_modelo_registro');
            });
        }

        // 4. INMUTABILIDAD CONTABLE: Snapshots históricos congelados en detalles_factura
        if (Schema::hasTable('detalles_factura')) {
            Schema::table('detalles_factura', function (Blueprint $table) {
                if (!Schema::hasColumn('detalles_factura', 'precio_unitario')) {
                    $table->decimal('precio_unitario', 18, 4)->nullable()->after('cantidad')
                          ->comment('Snapshot congelado del precio unitario base aplicado');
                }
                if (!Schema::hasColumn('detalles_factura', 'costo_unitario_momento')) {
                    $table->decimal('costo_unitario_momento', 18, 4)->nullable()->after('costo_unitario')
                          ->comment('Snapshot congelado del costo CPP al momento exacto de emisión');
                }
                if (!Schema::hasColumn('detalles_factura', 'porcentaje_iva')) {
                    $table->decimal('porcentaje_iva', 5, 2)->nullable()->after('alicuota_iva')
                          ->comment('Snapshot congelado de la alícuota IVA de ley');
                }
                if (!Schema::hasColumn('detalles_factura', 'tasa_cambio_momento')) {
                    $table->decimal('tasa_cambio_momento', 18, 4)->nullable()->after('porcentaje_iva')
                          ->comment('Snapshot congelado de la tasa oficial BCV al momento de la venta');
                }
            });
        }

        // 5. INMUTABILIDAD CONTABLE: Snapshots históricos congelados en detalles_compra
        if (Schema::hasTable('detalles_compra')) {
            Schema::table('detalles_compra', function (Blueprint $table) {
                if (!Schema::hasColumn('detalles_compra', 'costo_unitario_momento')) {
                    $table->decimal('costo_unitario_momento', 18, 4)->nullable()->after('precio_unitario')
                          ->comment('Snapshot congelado del costo unitario pactado');
                }
                if (!Schema::hasColumn('detalles_compra', 'porcentaje_iva')) {
                    $table->decimal('porcentaje_iva', 5, 2)->nullable()->after('alicuota_iva')
                          ->comment('Snapshot congelado de la alícuota IVA');
                }
                if (!Schema::hasColumn('detalles_compra', 'tasa_cambio_momento')) {
                    $table->decimal('tasa_cambio_momento', 18, 4)->nullable()->after('porcentaje_iva')
                          ->comment('Snapshot congelado de la tasa oficial BCV al momento de la compra');
                }
            });
        }

        // 6. BLOQUEO DURO FISCAL: Tabla periodos_fiscales
        if (!Schema::hasTable('periodos_fiscales')) {
            Schema::create('periodos_fiscales', function (Blueprint $table) {
                $table->id();
                $table->smallInteger('anio')->index();
                $table->tinyInteger('mes')->index();
                $table->string('estado', 20)->default('ABIERTO')->index()
                      ->comment('ABIERTO o CERRADO');
                $table->foreignId('cerrado_por_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->dateTime('fecha_cierre')->nullable();
                $table->text('observaciones')->nullable();
                $table->timestamps();

                $table->unique(['anio', 'mes'], 'uq_periodos_fiscales_anio_mes');
            });
        }
    }

    /**
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('periodos_fiscales');

        if (Schema::hasTable('detalles_compra')) {
            Schema::table('detalles_compra', function (Blueprint $table) {
                $cols = ['costo_unitario_momento', 'porcentaje_iva', 'tasa_cambio_momento'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('detalles_compra', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('detalles_factura')) {
            Schema::table('detalles_factura', function (Blueprint $table) {
                $cols = ['precio_unitario', 'costo_unitario_momento', 'porcentaje_iva', 'tasa_cambio_momento'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('detalles_factura', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('permiso_usuario');

        if (Schema::hasTable('usuarios')) {
            Schema::table('usuarios', function (Blueprint $table) {
                if (Schema::hasColumn('usuarios', 'pin_autorizacion')) {
                    $table->dropColumn('pin_autorizacion');
                }
            });
        }
    }
};
