<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        try {
            // Auto-verificación y migración del esquema en caso de tablas pendientes en el host
            if (!\Illuminate\Support\Facades\Schema::hasTable('cajas') || 
                !\Illuminate\Support\Facades\Schema::hasTable('vendedores') ||
                !\Illuminate\Support\Facades\Schema::hasTable('configuracion_sistema') ||
                !\Illuminate\Support\Facades\Schema::hasTable('empresa')) {
                \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            }
        } catch (\Throwable $e) {
            // Continuar al fallback de creación directa
        }

        // Doble garantía de autocreación defensiva si la migración de artisan no las creó
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('cajas')) {
                \App\Models\Caja::asegurarTablaExiste();
            }
            if (!\Illuminate\Support\Facades\Schema::hasTable('vendedores')) {
                \App\Models\Vendedor::asegurarTablaExiste();
            }
            // Auto-normalización de tasas_cambio para permitir historial continuo de ediciones y fecha/hora
            if (\Illuminate\Support\Facades\Schema::hasTable('tasas_cambio')) {
                // Eliminar índice único si aún existe para admitir múltiples cambios por día
                try {
                    \Illuminate\Support\Facades\DB::statement('DROP INDEX IF EXISTS tasas_cambio_moneda_origen_id_moneda_destino_id_fecha_unique');
                } catch (\Throwable $e) {}

                // Asegurar columna usuario_id
                if (!\Illuminate\Support\Facades\Schema::hasColumn('tasas_cambio', 'usuario_id')) {
                    \Illuminate\Support\Facades\Schema::table('tasas_cambio', function ($table) {
                        $table->foreignId('usuario_id')->nullable()->after('activa');
                    });
                }
            }
        } catch (\Throwable $e) {
            // Tolerante
        }
    }
}
