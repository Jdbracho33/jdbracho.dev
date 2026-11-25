<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar las migraciones: Tablas de Cajas, Vendedores y Relaciones con Facturas y Clientes.
     */
    public function up(): void
    {
        // 1. Tabla de Cajas / Terminales de Cobro
        if (!Schema::hasTable('cajas')) {
            Schema::create('cajas', function (Blueprint $table) {
                $table->id();
                $table->string('codigo', 30)->unique();
                $table->string('nombre', 100);
                $table->string('descripcion', 255)->nullable();
                $table->boolean('activa')->default(true);
                $table->foreignId('deposito_id')->nullable()->constrained('depositos')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 2. Tabla de Vendedores / Asesores Comerciales
        if (!Schema::hasTable('vendedores')) {
            Schema::create('vendedores', function (Blueprint $table) {
                $table->id();
                $table->string('codigo', 30)->unique();
                $table->string('nombre', 120);
                $table->string('cedula', 40)->nullable()->index();
                $table->string('telefono', 50)->nullable();
                $table->string('email', 150)->nullable();
                $table->decimal('comision_porcentaje', 5, 2)->default(0.00);
                $table->boolean('activo')->default(true);
                $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 3. Agregar Vendedor y Caja a la tabla de Facturas
        Schema::table('facturas', function (Blueprint $table) {
            if (!Schema::hasColumn('facturas', 'caja_id')) {
                $table->foreignId('caja_id')->nullable()->after('deposito_id')->constrained('cajas')->nullOnDelete();
            }
            if (!Schema::hasColumn('facturas', 'caja_nombre')) {
                $table->string('caja_nombre', 100)->nullable()->after('caja_id');
            }
            if (!Schema::hasColumn('facturas', 'vendedor_id')) {
                $table->foreignId('vendedor_id')->nullable()->after('cliente_id')->constrained('vendedores')->nullOnDelete();
            }
            if (!Schema::hasColumn('facturas', 'vendedor_nombre')) {
                $table->string('vendedor_nombre', 120)->nullable()->after('vendedor_id');
            }
        });

        // 4. Agregar registro del último vendedor y caja en que fue atendido cada cliente
        Schema::table('clientes', function (Blueprint $table) {
            if (!Schema::hasColumn('clientes', 'ultimo_vendedor_id')) {
                $table->foreignId('ultimo_vendedor_id')->nullable()->constrained('vendedores')->nullOnDelete();
            }
            if (!Schema::hasColumn('clientes', 'ultima_caja_id')) {
                $table->foreignId('ultima_caja_id')->nullable()->constrained('cajas')->nullOnDelete();
            }
            if (!Schema::hasColumn('clientes', 'ultima_atencion_en')) {
                $table->timestamp('ultima_atencion_en')->nullable();
            }
        });
    }

    /**
     * Revertir las migraciones.
     */
    public function down(): void
    {
        $isSqlite = DB::getDriverName() === 'sqlite';

        Schema::table('clientes', function (Blueprint $table) use ($isSqlite) {
            if (Schema::hasColumn('clientes', 'ultimo_vendedor_id')) {
                if (!$isSqlite) $table->dropForeign(['ultimo_vendedor_id']);
                $table->dropColumn('ultimo_vendedor_id');
            }
            if (Schema::hasColumn('clientes', 'ultima_caja_id')) {
                if (!$isSqlite) $table->dropForeign(['ultima_caja_id']);
                $table->dropColumn('ultima_caja_id');
            }
            if (Schema::hasColumn('clientes', 'ultima_atencion_en')) {
                $table->dropColumn('ultima_atencion_en');
            }
        });

        Schema::table('facturas', function (Blueprint $table) use ($isSqlite) {
            if (Schema::hasColumn('facturas', 'caja_id')) {
                if (!$isSqlite) $table->dropForeign(['caja_id']);
                $table->dropColumn(['caja_id', 'caja_nombre']);
            }
            if (Schema::hasColumn('facturas', 'vendedor_id')) {
                if (!$isSqlite) $table->dropForeign(['vendedor_id']);
                $table->dropColumn(['vendedor_id', 'vendedor_nombre']);
            }
        });

        Schema::dropIfExists('vendedores');
        Schema::dropIfExists('cajas');
    }
};
