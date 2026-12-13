<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Actividad\IndexActividadRequest;
use App\Http\Requests\Actividad\StoreActividadRequest;
use App\Models\ActividadEvento;
use App\Models\Evento;
use App\Queries\ActividadQuery;
use App\Services\ActividadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Agenda de un evento (`/eventos/{evento}/actividades`). Un evento de otra organización, o una actividad que no
 * es de ese evento, responden 404.
 */
class ActividadController extends Controller
{
    public function index(IndexActividadRequest $request, Evento $evento, ActividadQuery $consulta): View
    {
        $datos = ['evento' => $evento, 'actividades' => $consulta->paginar($evento, $request->filtros(), $request->porPagina())];

        // Petición AJAX del listado dinámico: solo la parcial. Sin JS, la página completa.
        return view($request->ajax() ? 'actividades._tabla' : 'actividades.index', $datos);
    }

    public function create(Evento $evento, ActividadService $actividades): View
    {
        Gate::authorize('create', ActividadEvento::class);
        $actividades->exigirEditable($evento);

        return view('actividades.create', ['evento' => $evento, 'actividad' => new ActividadEvento]);
    }

    public function store(StoreActividadRequest $request, Evento $evento, ActividadService $actividades): RedirectResponse
    {
        $actividad = $actividades->crear($evento, $request->validated());

        return $this->volver($evento, $actividad, "Actividad «{$actividad->titulo}» agregada a la agenda.");
    }

    private function volver(Evento $evento, ActividadEvento $actividad, string $mensaje): RedirectResponse
    {
        $respuesta = redirect()->route('eventos.actividades.index', $evento)->with('ok', $mensaje);

        // RF-M1-12: fuera de las fechas del evento se guarda igual, avisando.
        return $actividad->setRelation('evento', $evento)->fueraDelEvento()
            ? $respuesta->with('aviso', 'Ojo: la actividad queda fuera de las fechas del evento.')
            : $respuesta;
    }
}
