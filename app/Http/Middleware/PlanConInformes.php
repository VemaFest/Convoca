<?php

namespace App\Http\Middleware;

use App\Models\Organizacion;
use App\Support\Inquilino;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Los informes dependen del plan de la organización (RF-M8-10, RN-20); los paneles no. No es un permiso de la persona,
 * por lo mismo que en PlanConGafetes. Va después de `inquilino`.
 */
class PlanConInformes
{
    public static function incluidos(): bool
    {
        return (bool) Organizacion::find(Inquilino::id())?->plan->incluye_informes;
    }

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(self::incluidos(), 403, 'El plan de la organización no incluye informes.');

        return $next($request);
    }
}
