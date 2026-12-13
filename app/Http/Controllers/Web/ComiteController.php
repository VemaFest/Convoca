<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comite\IndexComiteRequest;
use App\Http\Requests\Comite\StoreComiteRequest;
use App\Http\Requests\Comite\UpdateComiteRequest;
use App\Http\Requests\Miembro\IndexMiembroRequest;
use App\Models\ComiteEvento;
use App\Models\Evento;
use App\Models\RolComite;
use App\Queries\ComiteMiembroQuery;
use App\Queries\ComiteQuery;
use App\Services\ComiteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Comités (RF-M5-01): se listan y se crean a través del evento; después tienen su propia dirección
 * (`/comites/{comite}`). Lo de otra organización responde 404.
 */
class ComiteController extends Controller
{
    public function index(IndexComiteRequest $request, Evento $evento, ComiteQuery $consulta): View
    {
        $datos = ['evento' => $evento, 'comites' => $consulta->paginar($evento, $request->filtros(), $request->porPagina())];

        // Petición AJAX del listado dinámico: solo la parcial. Sin JS, la página completa.
        return view($request->ajax() ? 'comites._tabla' : 'comites.index', $datos);
    }

    public function create(Evento $evento, ComiteService $comites): View
    {
        Gate::authorize('create', ComiteEvento::class);
        $comites->exigirEditable($evento);

        return view('comites.create', ['evento' => $evento, 'comite' => new ComiteEvento]);
    }

    public function store(StoreComiteRequest $request, Evento $evento, ComiteService $comites): RedirectResponse
    {
        $comite = $comites->crear($evento, $request->validated());

        return redirect()->route('eventos.comites.index', $evento)->with('ok', "Comité «{$comite->nombre_comite}» creado.");
    }

    /**
     * El comité con su equipo, en una sola pantalla.
     */
    public function show(IndexMiembroRequest $request, ComiteEvento $comite, ComiteMiembroQuery $equipo): View
    {
        Gate::authorize('view', $comite);

        $datos = ['comite' => $comite, 'evento' => $comite->evento, 'miembros' => $equipo->paginar($comite, $request->filtros(), $request->porPagina())];

        // Petición AJAX del listado dinámico: solo la parcial.
        return $request->ajax()
            ? view('miembros._tabla', $datos)
            : view('comites.show', $datos + ['roles' => RolComite::orderBy('id_rol_comite')->pluck('nombre_rol_comite', 'id_rol_comite')]);
    }

    public function edit(ComiteEvento $comite, ComiteService $comites): View
    {
        Gate::authorize('update', $comite);
        $comites->exigirEditable($comite->evento);

        return view('comites.edit', ['comite' => $comite, 'evento' => $comite->evento]);
    }

    public function update(UpdateComiteRequest $request, ComiteEvento $comite, ComiteService $comites): RedirectResponse
    {
        $comites->actualizar($comite, $request->validated());

        return redirect()->route('eventos.comites.index', $comite->evento)->with('ok', "Comité «{$comite->nombre_comite}» actualizado.");
    }

    public function eliminar(ComiteEvento $comite, ComiteService $comites): View
    {
        Gate::authorize('delete', $comite);
        $comites->exigirEditable($comite->evento);

        return view('comites.eliminar', ['comite' => $comite, 'evento' => $comite->evento]);
    }

    public function destroy(ComiteEvento $comite, ComiteService $comites): RedirectResponse
    {
        Gate::authorize('delete', $comite);
        $comites->eliminar($comite);

        return redirect()->route('eventos.comites.index', $comite->evento)->with('ok', "Comité «{$comite->nombre_comite}» enviado a la papelera.");
    }

    public function papelera(IndexComiteRequest $request, Evento $evento, ComiteQuery $consulta): View
    {
        Gate::authorize('viewTrash', ComiteEvento::class);

        $datos = ['evento' => $evento, 'comites' => $consulta->paginarPapelera($evento, $request->filtros(), $request->porPagina())];

        return view($request->ajax() ? 'comites._tabla_papelera' : 'comites.papelera', $datos);
    }

    public function restaurar(ComiteEvento $comite, ComiteService $comites): RedirectResponse
    {
        Gate::authorize('restore', $comite);
        $respuesta = redirect()->route('eventos.comites.index', $comite->evento);

        if (! $comite->trashed()) {
            return $respuesta->with('aviso', 'Ese comité no estaba en la papelera.');
        }

        $comites->restaurar($comite);

        return $respuesta->with('ok', "Comité «{$comite->nombre_comite}» restaurado.");
    }
}
