<?php

namespace App\Http\Middleware;

use App\Services\GafetePdfService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Los gafetes dependen del plan de la organización (RF-M7-05, RN-20). No es un permiso de la persona: un permiso se lo
 * saltaría el Superadministrador (`Gate::before`), y el plan es de la organización en la que actúa. Va después de
 * `inquilino` o de `portal`; en el portal responde 404, como todo lo que ahí no existe.
 */
class PlanConGafetes
{
    public function __construct(private GafetePdfService $gafetes) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->gafetes->incluidosEnElPlan()) {
            abort($request->attributes->has('organizacion') ? 404 : 403, 'El plan de la organización no incluye gafetes.');
        }

        return $next($request);
    }
}
