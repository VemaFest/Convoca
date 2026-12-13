<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Asistencia\EscanearRequest;
use App\Http\Requests\Asistencia\IndexAsistenciaRequest;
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

    public function show(IndexAsistenciaRequest $request, Evento $evento, InscripcionQuery $inscripciones, AsistenciaQuery $asistencia): View
    {
        Gate::authorize('create', AsistenciaEvento::class);
        $asistentes = $asistencia->paginar($evento, $request->filtros(), $request->porPagina());

        // Petición AJAX del listado dinámico: solo la parcial.
        if ($request->ajax()) {
            return view('registro-entrada._asistentes', ['evento' => $evento, 'inscripciones' => $asistentes]);
        }

        $entrada = session('entrada');

        return view('registro-entrada.show', [
            'asistentes' => $asistentes,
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
        $inscripcion = $request->filled('id_inscripcion')
            ? Inscripcion::find($request->integer('id_inscripcion'))
            : $asistencias->buscar($request->validated('codigo_qr'));
        $entrada = $asistencias->registrar($inscripcion, $evento);

        return redirect()->route('registro-entrada.show', $evento)->with('entrada', [
            'tono' => $entrada->resultado->tono(),
            'titulo' => $entrada->resultado->titulo(),
            'mensaje' => $entrada->mensaje,
            'aviso' => $entrada->aviso,
            'inscripcion' => $entrada->inscripcion?->getKey(),
        ]);
    }
}
