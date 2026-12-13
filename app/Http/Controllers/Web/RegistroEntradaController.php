<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Asistencia\EscanearRequest;
use App\Http\Requests\Asistencia\IndexRegistroEntradaRequest;
use App\Models\AsistenciaEvento;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Queries\AsistenciaQuery;
use App\Queries\InscripcionQuery;
use App\Queries\RegistroEntradaQuery;
use App\Services\AsistenciaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * La pantalla de la puerta (RF-M4-01), pensada para teléfono. Primero se elige el evento; el código se escanea o se
 * escribe y el resultado se muestra al volver a la pantalla.
 */
class RegistroEntradaController extends Controller
{
    public function index(IndexRegistroEntradaRequest $request, RegistroEntradaQuery $consulta): View
    {
        $eventos = $consulta->eventos($request->filtros(), $request->porPagina());

        // Petición AJAX del listado dinámico: solo la parcial.
        return $request->ajax()
            ? view('registro-entrada._tabla', compact('eventos'))
            : view('registro-entrada.index', compact('eventos'));
    }

    public function show(Evento $evento, InscripcionQuery $inscripciones, AsistenciaQuery $asistencia): View
    {
        Gate::authorize('create', AsistenciaEvento::class);
        $entrada = session('entrada');

        return view('registro-entrada.show', [
            'evento' => $evento,
            'entrada' => $entrada,
            'totales' => $asistencia->totales($evento),
            'inscripcion' => isset($entrada['inscripcion'])
                ? $inscripciones->conSaldo(Inscripcion::findOrFail($entrada['inscripcion']))->load(['participante', 'evento'])
                : null,
        ]);
    }

    public function store(EscanearRequest $request, Evento $evento, AsistenciaService $asistencias): RedirectResponse
    {
        $entrada = $asistencias->registrar($asistencias->buscar($request->validated('codigo_qr')), $evento);

        return redirect()->route('registro-entrada.show', $evento)->with('entrada', [
            'tono' => $entrada->resultado->tono(),
            'titulo' => $entrada->resultado->titulo(),
            'mensaje' => $entrada->mensaje,
            'aviso' => $entrada->aviso,
            'inscripcion' => $entrada->inscripcion?->getKey(),
        ]);
    }
}
