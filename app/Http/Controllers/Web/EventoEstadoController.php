<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Evento\CambiarEstadoEventoRequest;
use App\Models\Evento;
use App\Services\EventoEstadoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Cambio de estado de un evento. Ningún paso tiene marcha atrás, así que todos se confirman antes.
 */
class EventoEstadoController extends Controller
{
    public function confirmar(CambiarEstadoEventoRequest $request, Evento $evento, EventoEstadoService $estados): View
    {
        $estados->exigirTransicion($evento, $request->estado());

        return view('eventos.estado', ['evento' => $evento, 'estado' => $request->estado()]);
    }

    public function update(CambiarEstadoEventoRequest $request, Evento $evento, EventoEstadoService $estados): RedirectResponse
    {
        $estados->cambiar($evento, $request->estado());

        return redirect()->route('eventos.show', $evento)
            ->with('ok', "El evento «{$evento->nombre_evento}» pasó a {$evento->estado->nombre_estado_evento}.");
    }
}
