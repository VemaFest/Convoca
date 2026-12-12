<?php

namespace App\Providers;

use App\Support\Inquilino;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Un inquilino por petición: no guarda estado entre una y otra.
        $this->app->scoped(Inquilino::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.convoca');
    }
}
