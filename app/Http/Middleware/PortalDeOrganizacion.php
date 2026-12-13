<?php

namespace App\Http\Middleware;

use App\Models\Organizacion;
use App\Support\Inquilino;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * El portal público (módulo 6): el inquilino sale del slug de la URL y de ningún otro lado, así que todo lo que
 * corre adentro pasa por el Global Scope de esa organización, haya o no alguien con sesión.
 *
 * Una organización inexistente, en la papelera, suspendida o vencida no tiene portal (RF-M6-12): 404 en los
 * cuatro casos, para no contarle a un desconocido en qué estado está.
 */
class PortalDeOrganizacion
{
    public function handle(Request $request, Closure $next): Response
    {
        $organizacion = Organizacion::query()->where('slug', (string) $request->route('slug'))->first();

        abort_unless($organizacion?->permiteAcceso() === true, 404);

        $request->attributes->set('organizacion', $organizacion);
        View::share('organizacion', $organizacion);

        return Inquilino::como($organizacion, fn () => $next($request));
    }
}
