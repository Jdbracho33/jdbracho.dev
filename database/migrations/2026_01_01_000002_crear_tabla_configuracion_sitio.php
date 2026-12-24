<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('configuracion_sitio')) {
            Schema::create('configuracion_sitio', function (Blueprint $table) {
                $table->id();
                $table->string('nombre_marca', 120)->default('DevStudio');
                $table->string('eslogan', 180)->default('Ingeniería de Software, Programas y Academia Técnica');
                $table->string('descripcion_corta', 300)->nullable();
                $table->text('biografia_autor')->nullable();
                $table->string('logo_claro', 255)->nullable();
                $table->string('logo_oscuro', 255)->nullable();
                $table->string('favicon', 255)->nullable();
                $table->string('color_primario', 30)->default('#4f46e5');
                $table->string('email_contacto', 150)->nullable();
                $table->string('telefono_whatsapp', 35)->nullable();
                $table->string('url_github', 255)->nullable();
                $table->string('url_youtube', 255)->nullable();
                $table->string('url_linkedin', 255)->nullable();
                $table->string('url_instagram', 255)->nullable();
                $table->string('url_x', 255)->nullable();
                $table->string('url_comunidad', 255)->nullable();
                $table->decimal('tasa_referencia_bs', 14, 4)->default(50.0000);
                $table->string('moneda_referencia', 10)->default('USD');
                $table->boolean('mostrar_referencia_bs')->default(true);
                $table->string('seo_titulo_defecto', 160)->nullable();
                $table->string('seo_descripcion_defecto', 300)->nullable();
                $table->string('seo_imagen_og', 255)->nullable();
                $table->boolean('registro_publico_habilitado')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracion_sitio');
    }
};
