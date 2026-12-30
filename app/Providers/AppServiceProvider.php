<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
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

        // La página de una lista sale de la dirección, y cualquiera puede escribir ahí un número imposible.
        // Se deja entre 1 y 10.000 para que no dé error: con uno enorme, la cuenta de por dónde empezar se desborda.
        Paginator::currentPageResolver(fn (string $nombre = 'page') => max(1, min(10000, (int) filter_var(request()->query($nombre), FILTER_VALIDATE_INT))));
    }
}
