<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('usuarios')) {
            Schema::create('usuarios', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 120);
                $table->string('email', 150)->unique();
                $table->timestamp('email_verificado_en')->nullable();
                $table->string('password');
                $table->string('telefono', 30)->nullable();
                $table->string('titulo_profesional', 120)->nullable();
                $table->text('biografia')->nullable();
                $table->string('avatar', 255)->nullable();
                $table->boolean('activo')->default(true)->index();
                $table->rememberToken();
                $table->timestamps();

                $table->index(['activo', 'created_at'], 'idx_usuarios_activo_creado');
            });
        }

        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }

        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 80)->unique();
                $table->string('clave', 80)->unique();
                $table->string('descripcion', 220)->nullable();
                $table->boolean('es_sistema')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('permisos')) {
            Schema::create('permisos', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 100);
                $table->string('clave', 100)->unique();
                $table->string('modulo', 60)->index();
                $table->string('descripcion', 220)->nullable();
                $table->timestamps();

                $table->index(['modulo', 'clave'], 'idx_permisos_modulo_clave');
            });
        }

        if (! Schema::hasTable('rol_usuario')) {
            Schema::create('rol_usuario', function (Blueprint $table) {
                $table->id();
                $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
                $table->foreignId('rol_id')->constrained('roles')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['usuario_id', 'rol_id'], 'uniq_rol_usuario');
                $table->index(['rol_id', 'usuario_id'], 'idx_rol_usuario_inverso');
            });
        }

        if (! Schema::hasTable('permiso_rol')) {
            Schema::create('permiso_rol', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rol_id')->constrained('roles')->cascadeOnDelete();
                $table->foreignId('permiso_id')->constrained('permisos')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['rol_id', 'permiso_id'], 'uniq_permiso_rol');
            });
        }

        if (! Schema::hasTable('permiso_usuario')) {
            Schema::create('permiso_usuario', function (Blueprint $table) {
                $table->id();
                $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
                $table->foreignId('permiso_id')->constrained('permisos')->cascadeOnDelete();
                $table->boolean('concedido')->default(true);
                $table->timestamps();

                $table->unique(['usuario_id', 'permiso_id'], 'uniq_permiso_usuario');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('permiso_usuario');
        Schema::dropIfExists('permiso_rol');
        Schema::dropIfExists('rol_usuario');
        Schema::dropIfExists('permisos');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('usuarios');
    }
};
