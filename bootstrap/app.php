<?php

use App\Http\Middleware\OrganizacionActiva;
use App\Http\Middleware\RequiereInquilino;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['inquilino' => RequiereInquilino::class, 'organizacion.activa' => OrganizacionActiva::class]);

        // Antes del binding de modelos: con el scope, un registro sin inquilino daría un 404
        // engañoso en lugar de la invitación a entrar a una organización.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: RequiereInquilino::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
