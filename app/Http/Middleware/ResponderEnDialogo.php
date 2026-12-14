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
 *  - El mensaje puede ser de éxito (`ok`), un aviso (`aviso`) o un rechazo de una regla de negocio (`error`, p. ej. el
 *    borrado bloqueado porque algo lo usa): en los tres casos el diálogo se cierra y la lista se refresca, que es lo que
 *    deja ver el estado real.
 *  - Si la página desde donde se abrió el diálogo NO tiene una lista que refrescar (el JS lo avisa con `X-Dialogo-Sin-Lista`),
 *    por ejemplo eliminar un plan desde su propio detalle, el 204 lleva además `X-Dialogo-Destino` (adonde iba la
 *    redirección) y el mensaje se DEJA en la sesión: el JS navega allá y el aviso sale como siempre, en esa página.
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

        $tipo = collect(['ok', 'aviso', 'error'])->first(fn (string $clave) => $request->session()->has($clave));
        if ($tipo === null) {
            return $respuesta;
        }

        if ($request->hasHeader(Dialogo::CABECERA_SIN_LISTA)) {
            return response()->noContent()->withHeaders([
                'X-Dialogo-Destino' => $respuesta->getTargetUrl(),
                'Vary' => 'X-Dialogo',
            ]);
        }

        $mensaje = (string) $request->session()->get($tipo);
        $request->session()->forget($tipo);

        // El alta que continúa en otra pantalla (plan → sus tarifas) lo pide con Dialogo::NAVEGAR.
        $destino = $request->session()->pull(Dialogo::NAVEGAR) ? ['X-Dialogo-Destino' => $respuesta->getTargetUrl()] : [];

        return response()->noContent()->withHeaders($destino + [
            'X-Dialogo-Tipo' => $tipo,
            'X-Dialogo-Mensaje' => rawurlencode($mensaje),
            'Vary' => 'X-Dialogo',
        ]);
    }
}
