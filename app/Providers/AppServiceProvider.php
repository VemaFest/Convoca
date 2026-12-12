<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Inquilino;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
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

        // El Superadministrador puede todo en la plataforma y dentro de cualquier organización en la que actúe.
        Gate::before(fn (?User $usuario) => $usuario?->esSuperadministrador() ? true : null);
    }
}
