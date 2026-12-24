<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('configuracion_sitio')) {
            return;
        }

        Schema::table('configuracion_sitio', function (Blueprint $table): void {
            if (! Schema::hasColumn('configuracion_sitio', 'mail_remitente_correo')) {
                $table->string('mail_remitente_correo', 150)->nullable()->after('email_contacto');
            }
            if (! Schema::hasColumn('configuracion_sitio', 'mail_remitente_nombre')) {
                $table->string('mail_remitente_nombre', 120)->nullable()->after('mail_remitente_correo');
            }
            if (! Schema::hasColumn('configuracion_sitio', 'mail_responder_a')) {
                $table->string('mail_responder_a', 150)->nullable()->after('mail_remitente_nombre');
            }
            if (! Schema::hasColumn('configuracion_sitio', 'mail_driver')) {
                $table->string('mail_driver', 20)->default('env')->after('mail_responder_a');
            }
            if (! Schema::hasColumn('configuracion_sitio', 'mail_host')) {
                $table->string('mail_host', 180)->nullable()->after('mail_driver');
            }
            if (! Schema::hasColumn('configuracion_sitio', 'mail_puerto')) {
                $table->unsignedSmallInteger('mail_puerto')->nullable()->after('mail_host');
            }
            if (! Schema::hasColumn('configuracion_sitio', 'mail_esquema')) {
                $table->string('mail_esquema', 15)->nullable()->after('mail_puerto');
            }
            if (! Schema::hasColumn('configuracion_sitio', 'mail_usuario')) {
                $table->string('mail_usuario', 180)->nullable()->after('mail_esquema');
            }
            if (! Schema::hasColumn('configuracion_sitio', 'mail_password')) {
                $table->text('mail_password')->nullable()->after('mail_usuario');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('configuracion_sitio')) {
            return;
        }

        $columnas = array_values(array_filter([
            'mail_remitente_correo',
            'mail_remitente_nombre',
            'mail_responder_a',
            'mail_driver',
            'mail_host',
            'mail_puerto',
            'mail_esquema',
            'mail_usuario',
            'mail_password',
        ], static fn (string $col): bool => Schema::hasColumn('configuracion_sitio', $col)));

        if ($columnas !== []) {
            Schema::table('configuracion_sitio', function (Blueprint $table) use ($columnas): void {
                $table->dropColumn($columnas);
            });
        }
    }
};
