<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RF-MT-16 / RN-33: quien no ha cambiado su contraseña él mismo (la generó el sistema o se la restableció un
 * administrador) no usa nada hasta cambiarla. Vale para todos, también el Superadministrador.
 *
 * Web: se lo lleva a «Cambiar mi contraseña». API: 403 con el motivo. Las rutas que sí responden (esa pantalla,
 * su envío y cerrar sesión) lo excluyen en `routes/` con `withoutMiddleware`, así que toda ruta nueva nace cubierta.
 */
class ExigeCambioDePassword
{
    public const MENSAJE = 'Antes de seguir tenés que cambiar tu contraseña.';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->debeCambiarPassword()) {
            return $next($request);
        }

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => self::MENSAJE], 403);
        }

        return redirect()->route('perfil.password');
    }
}
