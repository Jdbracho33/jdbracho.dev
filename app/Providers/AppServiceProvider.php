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
        // Activar modo estricto de Eloquent fuera de producción para prevenir N+1,
        // atributos no asignados y desbordes perezosos.
        \Illuminate\Database\Eloquent\Model::shouldBeStrict(!app()->isProduction());

        // Laravel 12 provee whereLike() y orWhereLike() de forma nativa en Eloquent y Query Builder
        // con soporte transparente e insensible a mayúsculas para MySQL, SQLite y PostgreSQL.
    }
}
