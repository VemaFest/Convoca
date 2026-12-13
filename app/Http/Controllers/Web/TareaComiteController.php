<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tarea\IndexTareaRequest;
use App\Http\Requests\Tarea\StoreTareaRequest;
use App\Http\Requests\Tarea\UpdateTareaRequest;
use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\TareaComite;
use App\Queries\TareaQuery;
use App\Services\ComiteService;
use App\Services\TareaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Las tareas de un comité (RF-M5-05): la pestaña «Tareas» del comité. Lo de otra organización responde 404.
 */
class TareaComiteController extends Controller
{
    public function index(IndexTareaRequest $request, ComiteEvento $comite, TareaQuery $consulta): View
    {
        $datos = ['comite' => $comite, 'evento' => $comite->evento, 'tareas' => $consulta->paginar($comite, $request->filtros(), $request->porPagina())];

        // Petición AJAX del listado dinámico: solo la parcial.
        return view($request->ajax() ? 'tareas._tabla' : 'tareas.index', $datos);
    }

    public function create(ComiteEvento $comite, ComiteService $comites): View
    {
        Gate::authorize('create', TareaComite::class);
        $comites->exigirEditable($comite->evento);

        return view('tareas.create', ['comite' => $comite, 'tarea' => new TareaComite, 'equipo' => $this->equipo($comite)]);
    }

    public function store(StoreTareaRequest $request, ComiteEvento $comite, TareaService $tareas): RedirectResponse
    {
        $tarea = $tareas->crear($comite, $request->datos(), $request->idMiembro());

        return redirect()->route('comites.tareas.index', $comite)->with('ok', "Tarea «{$tarea->titulo}» creada.");
    }

    public function edit(TareaComite $tarea, ComiteService $comites): View
    {
        Gate::authorize('update', $tarea);
        $comites->exigirEditable($tarea->comite->evento);

        return view('tareas.edit', ['comite' => $tarea->comite, 'tarea' => $tarea, 'equipo' => $this->equipo($tarea->comite)]);
    }

    public function update(UpdateTareaRequest $request, TareaComite $tarea, TareaService $tareas): RedirectResponse
    {
        $tarea = $tareas->actualizar($tarea, $request->datos(), $request->idMiembro());

        return redirect()->route('comites.tareas.index', $tarea->id_comite)->with('ok', "Tarea «{$tarea->titulo}» actualizada.");
    }

    public function eliminar(TareaComite $tarea, ComiteService $comites): View
    {
        Gate::authorize('delete', $tarea);
        $comites->exigirEditable($tarea->comite->evento);

        return view('tareas.eliminar', ['tarea' => $tarea]);
    }

    public function destroy(TareaComite $tarea, TareaService $tareas): RedirectResponse
    {
        Gate::authorize('delete', $tarea);
        $tareas->eliminar($tarea);

        return redirect()->route('comites.tareas.index', $tarea->id_comite)->with('ok', "Tarea «{$tarea->titulo}» enviada a la papelera.");
    }

    public function papelera(IndexTareaRequest $request, ComiteEvento $comite, TareaQuery $consulta): View
    {
        Gate::authorize('viewTrash', TareaComite::class);

        $datos = ['comite' => $comite, 'tareas' => $consulta->paginarPapelera($comite, $request->filtros(), $request->porPagina())];

        return view($request->ajax() ? 'tareas._tabla_papelera' : 'tareas.papelera', $datos);
    }

    public function restaurar(TareaComite $tarea, TareaService $tareas): RedirectResponse
    {
        Gate::authorize('restore', $tarea);
        $respuesta = redirect()->route('comites.tareas.index', $tarea->id_comite);

        if (! $tarea->trashed()) {
            return $respuesta->with('aviso', 'Esa tarea no estaba en la papelera.');
        }

        $tareas->restaurar($tarea);

        return $respuesta->with('ok', "Tarea «{$tarea->titulo}» restaurada.");
    }

    /**
     * El selector de responsable: solo el equipo de este comité.
     *
     * @return array<int, string>
     */
    private function equipo(ComiteEvento $comite): array
    {
        return $comite->miembros()->with('participante')->orderBy('id_miembro')->get()
            ->mapWithKeys(fn (ComiteMiembro $miembro) => [$miembro->id_miembro => $miembro->participante->nombreCompleto()])->all();
    }
}
