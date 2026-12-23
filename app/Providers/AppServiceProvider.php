<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Registra servicios de la aplicación.
     */
    public function register(): void
    {
        //
    }

    /**
     * Configuración al arrancar.
     */
    public function boot(): void
    {
        // En desarrollo, avisa de consultas repetidas (N+1) y de campos mal escritos.
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
