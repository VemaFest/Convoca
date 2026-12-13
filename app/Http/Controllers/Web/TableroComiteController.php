<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comite\IndexAvanceRequest;
use App\Models\Evento;
use App\Services\ComiteAvanceService;
use Illuminate\View\View;

/**
 * El avance de los comités de un evento (RF-M5-10). Lo de otra organización responde 404.
 */
class TableroComiteController extends Controller
{
    public function avance(IndexAvanceRequest $request, Evento $evento, ComiteAvanceService $avance): View
    {
        $datos = ['evento' => $evento, 'comites' => $avance->paginar($evento, $request->filtros(), $request->porPagina())];

        // Petición AJAX del listado dinámico: solo la parcial.
        return view($request->ajax() ? 'comites._tabla_avance' : 'comites.avance', $datos);
    }
}
