<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class OptimizarProduccion extends Command
{
    protected $signature = 'erp:optimizar';
    protected $description = 'Limpia y optimiza la configuración, rutas y vistas para máximo rendimiento en producción';

    public function handle(): int
    {
        $this->info("Iniciando optimización del entorno de producción ERP...");

        $this->call('config:clear');
        $this->info("✓ Caché de configuración limpiada.");

        $this->call('route:clear');
        $this->info("✓ Caché de rutas limpiada.");

        $this->call('view:clear');
        $this->info("✓ Caché de vistas Blade limpiada.");

        $this->info("¡Entorno de producción optimizado y refrescado exitosamente!");
        return self::SUCCESS;
    }
}
