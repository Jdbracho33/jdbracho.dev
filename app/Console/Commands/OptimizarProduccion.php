<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class OptimizarProduccion extends Command
{
    protected $signature = 'erp:optimizar {--clear : Limpia las cachés en lugar de compilarlas}';
    protected $description = 'Compila o limpia las cachés de configuración, rutas y vistas para máximo rendimiento en producción';

    public function handle(): int
    {
        if ($this->option('clear') || app()->environment('testing')) {
            $this->info("Limpiando cachés del entorno ERP...");
            $this->call('config:clear');
            $this->call('route:clear');
            $this->call('view:clear');
            $this->info("✓ Cachés de configuración, rutas y vistas limpiadas exitosamente.");
            return self::SUCCESS;
        }

        $this->info("Compilando y optimizando cachés para el entorno de producción...");

        $this->call('config:cache');
        $this->info("✓ Caché de configuración compilada.");

        $this->call('route:cache');
        $this->info("✓ Caché de rutas compilada.");

        $this->call('view:cache');
        $this->info("✓ Caché de vistas Blade compilada.");

        $this->info("¡Entorno de producción optimizado y precompilado exitosamente!");
        return self::SUCCESS;
    }
}
