<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Asistencia\IndexAsistenciaRequest;
use App\Models\Evento;
use App\Queries\AsistenciaQuery;
use Illuminate\View\View;

/**
 * Presentes y ausentes de un evento (RF-M4-09), con sus totales.
 */
class AsistenciaEventoController extends Controller
{
    public function index(IndexAsistenciaRequest $request, Evento $evento, AsistenciaQuery $consulta): View
    {
        $datos = ['evento' => $evento, 'inscripciones' => $consulta->paginar($evento, $request->filtros(), $request->porPagina())];

        // Petición AJAX del listado dinámico: solo la parcial.
        return $request->ajax()
            ? view('asistencias._tabla', $datos)
            : view('asistencias.index', $datos + ['totales' => $consulta->totales($evento)]);
    }
}
