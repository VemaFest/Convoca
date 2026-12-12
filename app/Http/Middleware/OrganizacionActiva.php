<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * RF-MT-06: niega el acceso a los usuarios de una organización inactiva o vencida, aunque ya
 * tengan sesión o token. El estado lo resuelve `Organizacion::estado()` (RN-21), la misma
 * implementación que el badge del listado. El Superadministrador no pertenece a ninguna
 * organización y no se ve afectado.
 *
 * Web: se cierra la sesión y se vuelve al login con el motivo. API: 403 con el motivo; el
 * token no se revoca, así que entra de nuevo apenas la organización se reactive.
 */
class OrganizacionActiva
{
    public function handle(Request $request, Closure $next): Response
    {
        $motivo = $request->user()?->motivoDeNegacionPorOrganizacion();

        if ($motivo === null) {
            return $next($request);
        }

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => $motivo], 403);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['username' => $motivo]);
    }
}
