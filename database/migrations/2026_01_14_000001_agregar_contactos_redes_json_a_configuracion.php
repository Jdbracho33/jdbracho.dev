<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuracion_sitio', function (Blueprint $table): void {
            $table->json('contactos_redes_json')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('configuracion_sitio', function (Blueprint $table): void {
            $table->dropColumn('contactos_redes_json');
        });
    }
};
