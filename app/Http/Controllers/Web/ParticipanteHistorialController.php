<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Participante\IndexHistorialRequest;
use App\Models\EstadoInscripcion;
use App\Models\Participante;
use App\Queries\InscripcionQuery;
use Illuminate\View\View;

/** Historial de eventos de un participante (RF-M2-06), de solo lectura. */
class ParticipanteHistorialController extends Controller
{
    public function index(IndexHistorialRequest $request, Participante $participante, InscripcionQuery $consulta): View
    {
        $datos = ['participante' => $participante, 'inscripciones' => $consulta->historial($participante, $request->filtros(), $request->porPagina())];

        // Petición AJAX del listado dinámico: solo la parcial.
        return $request->ajax()
            ? view('participantes.historial._tabla', $datos)
            : view('participantes.historial.index', $datos + ['estados' => EstadoInscripcion::orderBy('id_estado_inscripcion')->pluck('nombre_estado_inscripcion', 'id_estado_inscripcion')]);
    }
}
