<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Queries\CarteleraQuery;
use App\Services\CupoService;
use Illuminate\View\View;

/**
 * El detalle público de un evento (RF-M6-02). Solo existe mientras está Abierto (RF-M1-10): cualquier otro, o uno
 * de otra organización, es un 404.
 */
class PublicoEventoController extends Controller
{
    public function show(string $slug, int $evento, CarteleraQuery $consulta, CupoService $cupo): View
    {
        $evento = $consulta->evento($evento);

        return view('portal.evento', [
            'evento' => $evento,
            'actividades' => $evento->actividades()->orderBy('fecha_hora_inicio')->orderBy('id_actividad')->get(),
            'cuposDisponibles' => $cupo->disponibles($evento),
        ]);
    }
}
