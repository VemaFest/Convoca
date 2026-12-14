<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Actividad\IndexActividadRequest;
use App\Http\Requests\Actividad\StoreActividadRequest;
use App\Http\Requests\Actividad\UpdateActividadRequest;
use App\Models\ActividadEvento;
use App\Models\Evento;
use App\Queries\ActividadQuery;
use App\Services\ActividadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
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

        // Se propone a continuación de la última, o al inicio del evento: casi siempre es lo que se iba a escribir.
        $inicio = $evento->actividades()->max('fecha_hora_fin');
        $inicio = $inicio === null ? $evento->fecha_inicio : Carbon::parse($inicio);

        return view('actividades.create', [
            'evento' => $evento,
            'actividad' => new ActividadEvento(['fecha_hora_inicio' => $inicio, 'fecha_hora_fin' => $inicio->copy()->addHour()]),
        ]);
    }

    public function store(StoreActividadRequest $request, Evento $evento, ActividadService $actividades): RedirectResponse
    {
        $actividad = $actividades->crear($evento, $request->validated());

        return $this->volver($evento, $actividad, "Actividad «{$actividad->titulo}» agregada a la agenda.");
    }

    public function edit(Evento $evento, ActividadEvento $actividad, ActividadService $actividades): View
    {
        Gate::authorize('update', $actividad);
        $actividades->exigirEditable($evento);

        return view('actividades.edit', ['evento' => $evento, 'actividad' => $actividad]);
    }

    public function update(UpdateActividadRequest $request, Evento $evento, ActividadEvento $actividad, ActividadService $actividades): RedirectResponse
    {
        $actividades->actualizar($actividad, $request->validated());

        return $this->volver($evento, $actividad, "Actividad «{$actividad->titulo}» actualizada.");
    }

    public function eliminar(Evento $evento, ActividadEvento $actividad, ActividadService $actividades): View
    {
        Gate::authorize('delete', $actividad);
        $actividades->exigirEditable($evento);

        return view('actividades.eliminar', ['evento' => $evento, 'actividad' => $actividad]);
    }

    public function destroy(Evento $evento, ActividadEvento $actividad, ActividadService $actividades): RedirectResponse
    {
        Gate::authorize('delete', $actividad);
        $actividades->eliminar($actividad);

        return redirect()->route('eventos.actividades.index', $evento)->with('ok', "Actividad «{$actividad->titulo}» enviada a la papelera.");
    }

    public function papelera(IndexActividadRequest $request, Evento $evento, ActividadQuery $consulta): View
    {
        Gate::authorize('viewTrash', ActividadEvento::class);

        $datos = ['evento' => $evento, 'actividades' => $consulta->paginarPapelera($evento, $request->filtros(), $request->porPagina())];

        return view($request->ajax() ? 'actividades._tabla_papelera' : 'actividades.papelera', $datos);
    }

    public function restaurar(Evento $evento, ActividadEvento $actividad, ActividadService $actividades): RedirectResponse
    {
        Gate::authorize('restore', $actividad);

        if (! $actividad->trashed()) {
            return redirect()->route('eventos.actividades.index', $evento)->with('aviso', 'Esa actividad ya estaba en la agenda.');
        }

        $actividades->restaurar($actividad);

        return $this->volver($evento, $actividad, "Actividad «{$actividad->titulo}» restaurada.");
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
