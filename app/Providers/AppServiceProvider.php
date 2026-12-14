<?php

namespace App\Providers;

use App\Enums\Rol;
use App\Models\User;
use App\Support\Inquilino;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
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

        // Portal público (RNF-09): por IP. Holgado, porque en una red compartida muchas personas salen por la misma.
        // Los paneles y los informes (RF-M8). Gate::before ya se los concede al Superadministrador.
        // Los pagos en informe son solo del Administrador (RF-M8-06).
        Gate::define('ver-informe-pagos', fn (User $usuario): bool => $usuario->hasRole(Rol::AdministradorOrganizacion->value));
        Gate::define('ver-panel', fn (User $usuario) => $usuario->hasAnyRole([Rol::AdministradorOrganizacion->value, Rol::Organizador->value]));
        // Cada envío es un correo a una persona: su propia cuenta, aparte del límite general de la API.
        RateLimiter::for('envio-gafete', fn (Request $request) => Limit::perMinute(20)->by('envio-gafete|'.$request->user()?->getKey()));
        RateLimiter::for('portal', fn (Request $request) => Limit::perMinute(120)->by('portal|'.$request->ip()));
        // El envío del formulario es lo que escribe en la base (RF-M6-09): mucho más estricto.
        RateLimiter::for('inscripcion-publica', fn (Request $request) => [
            Limit::perMinute(10)->by('inscripcion-minuto|'.$request->ip()),
            Limit::perHour(60)->by('inscripcion-hora|'.$request->ip()),
        ]);

        // `User` no lleva Global Scope (la autenticación lo consulta antes de que haya inquilino):
        // la ruta busca solo entre los usuarios de la organización en la que se actúa. Otro
        // da 404, igual que con las entidades con scope, y un Superadministrador nunca se alcanza.
        Route::bind('usuario', fn (string $valor) => User::whereNotNull('id_organizacion')
            ->where('id_organizacion', Inquilino::id())
            ->findOrFail($valor));

        // El Superadministrador puede todo en la plataforma y dentro de cualquier organización en la que actúe.
        Gate::before(fn (?User $usuario) => $usuario?->esSuperadministrador() ? true : null);
    }
}
