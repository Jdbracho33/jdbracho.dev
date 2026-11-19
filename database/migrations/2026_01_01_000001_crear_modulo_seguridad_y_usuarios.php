<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar las migraciones del Módulo de Seguridad y Usuarios.
     */
    public function up(): void
    {
        // 1. Tabla de Usuarios del Sistema
        Schema::create('usuarios', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('email', 150)->unique();
            $table->timestamp('email_verificado_en')->nullable();
            $table->string('password');
            $table->boolean('activo')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        // 2. Tokens de recuperación de contraseña y sesiones compatibles con Laravel
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        // 3. Tabla de Roles (Administrador, Cajero, Almacenista, Contador, etc.)
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 50)->unique();
            $table->string('descripcion', 200)->nullable();
            $table->timestamps();
        });

        // 4. Tabla de Permisos Granulares
        Schema::create('permisos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80);
            $table->string('clave', 80)->unique(); // Ej: 'ventas.crear', 'inventario.ajustar'
            $table->string('modulo', 50);          // Ej: 'VENTAS', 'INVENTARIO', 'CONTABILIDAD'
            $table->string('descripcion', 200)->nullable();
            $table->timestamps();
        });

        // 5. Tabla Pivote: rol_usuario
        Schema::create('rol_usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->foreignId('rol_id')->constrained('roles')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['usuario_id', 'rol_id']);
        });

        // 6. Tabla Pivote: permiso_rol
        Schema::create('permiso_rol', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rol_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permiso_id')->constrained('permisos')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['rol_id', 'permiso_id']);
        });

        // 7. Tabla de Auditoría y Bitácora de Transacciones
        Schema::create('bitacoras_auditoria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('modulo', 50);
            $table->string('accion', 30); // CREAR, EDITAR, ANULAR, ELIMINAR, LOGIN
            $table->string('tabla', 60);
            $table->unsignedBigInteger('registro_id')->nullable();
            $table->json('datos_anteriores')->nullable();
            $table->json('datos_nuevos')->nullable();
            $table->string('direccion_ip', 45)->nullable();
            $table->text('agente_usuario')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('bitacoras_auditoria');
        Schema::dropIfExists('permiso_rol');
        Schema::dropIfExists('rol_usuario');
        Schema::dropIfExists('permisos');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('usuarios');
    }
};
