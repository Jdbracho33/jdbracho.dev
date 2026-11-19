<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agregar campos de cumplimiento fiscal SENIAT a la configuración de la empresa.
     */
    public function up(): void
    {
        Schema::table('empresa', function (Blueprint $table) {
            $table->string('condicion_seniat', 80)->default('Contribuyente Ordinario')->after('identificacion_fiscal');
            $table->boolean('aplica_igtf_divisas')->default(false)->after('condicion_seniat');
            $table->decimal('porcentaje_igtf', 5, 2)->default(3.00)->after('aplica_igtf_divisas');
            $table->string('numero_providencia_seniat', 60)->default('SNAT/2011/00071')->after('porcentaje_igtf');
            $table->string('datos_imprenta_autorizada', 255)->nullable()->after('numero_providencia_seniat');
            $table->string('rango_control_asignado', 100)->nullable()->after('datos_imprenta_autorizada');
        });
    }

    /**
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::table('empresa', function (Blueprint $table) {
            $table->dropColumn([
                'condicion_seniat',
                'aplica_igtf_divisas',
                'porcentaje_igtf',
                'numero_providencia_seniat',
                'datos_imprenta_autorizada',
                'rango_control_asignado',
            ]);
        });
    }
};
