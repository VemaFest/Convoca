<?php

namespace App\Http\Middleware;

use App\Models\Organizacion;
use App\Support\Inquilino;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * El portal público (módulo 6): el inquilino sale de la URL y de ningún otro lado, así que todo lo que corre
 * adentro pasa por el Global Scope de esa organización, haya o no alguien con sesión. La URL trae el slug o, en la
 * consulta de la API (ERS §6.8), el código de una inscripción.
 *
 * Una organización inexistente, en la papelera, suspendida o vencida no tiene portal (RF-M6-12): 404 en los
 * cuatro casos, para no contarle a un desconocido en qué estado está.
 */
class PortalDeOrganizacion
{
    public function handle(Request $request, Closure $next): Response
    {
        $organizacion = $request->route('slug') === null
            ? $this->delCodigo((string) $request->route('codigo'))
            : Organizacion::query()->where('slug', (string) $request->route('slug'))->first();

        abort_unless($organizacion?->permiteAcceso() === true, 404);

        $request->attributes->set('organizacion', $organizacion);
        View::share('organizacion', $organizacion);

        return Inquilino::como($organizacion, fn () => $next($request));
    }

    /**
     * La única lectura sin filtro de organización del portal: todavía no hay inquilino y el código es lo que lo
     * dice. Solo devuelve la organización; la inscripción se vuelve a buscar después, ya con el scope.
     */
    private function delCodigo(string $codigo): ?Organizacion
    {
        $id = DB::table('inscripciones as i')->join('eventos as e', 'e.id_evento', '=', 'i.id_evento')
            ->where('i.codigo_qr', $codigo)->value('e.id_organizacion');

        return $id === null ? null : Organizacion::find($id);
    }
}
