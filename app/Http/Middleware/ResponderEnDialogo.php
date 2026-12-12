<?php

namespace App\Http\Middleware;

use App\Support\Dialogo;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Parte del servidor del diálogo (ver {@see Dialogo}).
 *
 *  - Toda respuesta lleva `Vary: X-Dialogo`: la misma URL sirve la página o el fragmento según la cabecera, y una
 *    caché no puede entregar el fragmento al que recarga la página.
 *  - Un envío del diálogo que salió bien (una redirección con mensaje) se responde 204 sin cuerpo. El mensaje, que sin
 *    JavaScript saldría en la página siguiente como aviso flash, viaja en una cabecera para que el JS lo muestre al
 *    refrescar la lista, y se saca de la sesión para que no vuelva a aparecer en la siguiente carga.
 */
class ResponderEnDialogo
{
    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);
        $respuesta->headers->set('Vary', 'X-Dialogo', false);

        if (! Dialogo::pide($request) || $request->isMethodSafe() || ! $respuesta instanceof RedirectResponse || ! $request->hasSession()) {
            return $respuesta;
        }

        $tipo = collect(['ok', 'aviso'])->first(fn (string $clave) => $request->session()->has($clave));
        if ($tipo === null) {
            return $respuesta;
        }

        $mensaje = (string) $request->session()->get($tipo);
        $request->session()->forget($tipo);

        return response()->noContent()->withHeaders([
            'X-Dialogo-Tipo' => $tipo,
            'X-Dialogo-Mensaje' => rawurlencode($mensaje),
            'Vary' => 'X-Dialogo',
        ]);
    }
}
