<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Migración formal idempotente para asegurar integridad estructural sin mutaciones DDL en runtime.
     */
    public function up(): void
    {
        // 1. Tabla 'cajas' y columnas de asociación
        if (!Schema::hasTable('cajas')) {
            Schema::create('cajas', function (Blueprint $table) {
                $table->id();
                $table->string('codigo', 30)->unique();
                $table->string('nombre', 100);
                $table->string('descripcion', 255)->nullable();
                $table->boolean('activa')->default(true);
                $table->foreignId('deposito_id')->nullable()->constrained('depositos')->nullOnDelete();
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->timestamps();
            });
        } else {
            Schema::table('cajas', function (Blueprint $table) {
                if (!Schema::hasColumn('cajas', 'usuario_id')) {
                    $table->unsignedBigInteger('usuario_id')->nullable()->after('deposito_id');
                }
                if (!Schema::hasColumn('cajas', 'deposito_id')) {
                    $table->unsignedBigInteger('deposito_id')->nullable()->after('activa');
                }
            });
        }

        // 2. Tabla 'usuarios': asegurar columnas de sucursal y regla de desactivación
        if (Schema::hasTable('usuarios')) {
            Schema::table('usuarios', function (Blueprint $table) {
                if (!Schema::hasColumn('usuarios', 'deposito_id')) {
                    $table->foreignId('deposito_id')
                        ->nullable()
                        ->after('activo')
                        ->constrained('depositos')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('usuarios', 'desactivado_en')) {
                    $table->timestamp('desactivado_en')->nullable()->after('activo');
                }
            });
        }

        // 3. Tabla 'depositos': asegurar atributos de sucursales multisitio
        if (Schema::hasTable('depositos')) {
            Schema::table('depositos', function (Blueprint $table) {
                if (!Schema::hasColumn('depositos', 'telefono')) {
                    $table->string('telefono', 50)->nullable()->after('ubicacion');
                }
                if (!Schema::hasColumn('depositos', 'direccion')) {
                    $table->text('direccion')->nullable()->after('telefono');
                }
                if (!Schema::hasColumn('depositos', 'ciudad')) {
                    $table->string('ciudad', 100)->nullable()->after('direccion');
                }
                if (!Schema::hasColumn('depositos', 'es_sucursal')) {
                    $table->boolean('es_sucursal')->default(true)->after('es_principal');
                }
            });
        }

        // 4. Tabla 'configuracion_sistema': asegurar columnas de licenciamiento y tasa BCV
        if (Schema::hasTable('configuracion_sistema')) {
            Schema::table('configuracion_sistema', function (Blueprint $table) {
                if (!Schema::hasColumn('configuracion_sistema', 'limite_usuarios')) {
                    $table->unsignedInteger('limite_usuarios')->default(5);
                }
                if (!Schema::hasColumn('configuracion_sistema', 'limite_cajas')) {
                    $table->unsignedInteger('limite_cajas')->default(2);
                }
                if (!Schema::hasColumn('configuracion_sistema', 'limite_sucursales')) {
                    $table->unsignedInteger('limite_sucursales')->default(1);
                }
                if (!Schema::hasColumn('configuracion_sistema', 'limite_facturas_mes')) {
                    $table->unsignedInteger('limite_facturas_mes')->default(0);
                }
                if (!Schema::hasColumn('configuracion_sistema', 'tipo_licencia')) {
                    $table->string('tipo_licencia', 40)->default('PROFESIONAL');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'fecha_emision_licencia')) {
                    $table->date('fecha_emision_licencia')->nullable();
                }
                if (!Schema::hasColumn('configuracion_sistema', 'fecha_vencimiento_licencia')) {
                    $table->date('fecha_vencimiento_licencia')->nullable();
                }
                if (!Schema::hasColumn('configuracion_sistema', 'llave_licencia')) {
                    $table->string('llave_licencia', 100)->nullable();
                }
                if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_nombre')) {
                    $table->string('distribuidor_nombre', 150)->nullable();
                }
                if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_rif')) {
                    $table->string('distribuidor_rif', 30)->nullable();
                }
                if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_telefono')) {
                    $table->string('distribuidor_telefono', 50)->nullable();
                }
                if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_email')) {
                    $table->string('distribuidor_email', 100)->nullable();
                }
                if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_whatsapp')) {
                    $table->string('distribuidor_whatsapp', 50)->nullable();
                }
                if (!Schema::hasColumn('configuracion_sistema', 'distribuidor_web')) {
                    $table->string('distribuidor_web', 150)->nullable();
                }
                if (!Schema::hasColumn('configuracion_sistema', 'modo_tasa_cambio')) {
                    $table->string('modo_tasa_cambio', 20)->default('manual');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'api_tasa_proveedor')) {
                    $table->string('api_tasa_proveedor', 50)->default('dolarapi');
                }
                if (!Schema::hasColumn('configuracion_sistema', 'auto_actualizar_tasa')) {
                    $table->boolean('auto_actualizar_tasa')->default(false);
                }
                if (!Schema::hasColumn('configuracion_sistema', 'ultima_sincronizacion_tasa')) {
                    $table->timestamp('ultima_sincronizacion_tasa')->nullable();
                }
            });
        }

        // 5. Tabla 'facturas': asegurar trazabilidad de caja
        if (Schema::hasTable('facturas')) {
            Schema::table('facturas', function (Blueprint $table) {
                if (!Schema::hasColumn('facturas', 'caja_id')) {
                    $table->unsignedBigInteger('caja_id')->nullable()->after('deposito_id');
                }
                if (!Schema::hasColumn('facturas', 'caja_nombre')) {
                    $table->string('caja_nombre', 100)->nullable()->after('caja_id');
                }
            });
        }

        // 6. Tabla 'clientes': asegurar trazabilidad de última terminal y vendedor
        if (Schema::hasTable('clientes')) {
            Schema::table('clientes', function (Blueprint $table) {
                if (!Schema::hasColumn('clientes', 'ultima_caja_id')) {
                    $table->unsignedBigInteger('ultima_caja_id')->nullable();
                }
                if (!Schema::hasColumn('clientes', 'ultimo_vendedor_id')) {
                    $table->unsignedBigInteger('ultimo_vendedor_id')->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Operación no destructiva intencionada para preservar integridad de datos
    }
};
