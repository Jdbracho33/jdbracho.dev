<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuracion_sitio', function (Blueprint $table): void {
            $table->boolean('bcv_auto_habilitado')->default(false);
            $table->string('bcv_api_url', 500)->nullable();
            $table->string('bcv_api_ruta_json', 120)->nullable();
            $table->text('bcv_api_token')->nullable();
            $table->unsignedSmallInteger('bcv_intervalo_minutos')->default(60);
            $table->timestamp('bcv_ultima_actualizacion_en')->nullable();
            $table->string('bcv_ultimo_estado', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('configuracion_sitio', function (Blueprint $table): void {
            $table->dropColumn([
                'bcv_auto_habilitado',
                'bcv_api_url',
                'bcv_api_ruta_json',
                'bcv_api_token',
                'bcv_intervalo_minutos',
                'bcv_ultima_actualizacion_en',
                'bcv_ultimo_estado',
            ]);
        });
    }
};
