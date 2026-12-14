<?php

use App\Http\Middleware\ExigeCambioDePassword;
use App\Http\Middleware\OrganizacionActiva;
use App\Http\Middleware\PlanConGafetes;
use App\Http\Middleware\PlanConInformes;
use App\Http\Middleware\PortalDeOrganizacion;
use App\Http\Middleware\RequiereInquilino;
use App\Http\Middleware\ResponderEnDialogo;
use App\Support\Dialogo;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'inquilino' => RequiereInquilino::class,
            'organizacion.activa' => OrganizacionActiva::class,
            'password.cambiada' => ExigeCambioDePassword::class,
            'portal' => PortalDeOrganizacion::class,
            'plan.gafetes' => PlanConGafetes::class,
            'plan.informes' => PlanConInformes::class,
        ]);

        // Servidor del diálogo: `Vary`, y el éxito de un envío del diálogo como 204 (ver App\Support\Dialogo).
        $middleware->web(append: [ResponderEnDialogo::class]);

        // El portal fija el inquilino desde el slug antes de resolver ningún modelo de la URL.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: PortalDeOrganizacion::class);

        // Antes del binding de modelos: con el scope, un registro sin inquilino daría un 404
        // engañoso en lugar de la invitación a entrar a una organización.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: RequiereInquilino::class);
        // Y antes de eso, en este orden: la organización suspendida (manda sobre todo) y el cambio de contraseña
        // obligatorio (manda sobre «entrá a una organización» y sobre el 404 de un registro ajeno).
        $middleware->prependToPriorityList(before: RequiereInquilino::class, prepend: ExigeCambioDePassword::class);
        $middleware->prependToPriorityList(before: ExigeCambioDePassword::class, prepend: OrganizacionActiva::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Un envío del diálogo con errores vuelve como 422 con el fragmento ya dibujado, no como redirección.
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            // Con o sin diálogo, la contraseña escrita no vuelve al formulario: hay que decírselo a la persona.
            Dialogo::recordarVaciados($request);

            return Dialogo::responderValidacion($e, $request);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
