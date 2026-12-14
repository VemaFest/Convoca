<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sede\IndexSedeRequest;
use App\Http\Requests\Sede\StoreSedeRequest;
use App\Http\Requests\Sede\UpdateSedeRequest;
use App\Models\EstadoEvento;
use App\Models\Sede;
use App\Queries\SedeQuery;
use App\Services\SedeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Sedes de la organización en la que se actúa (`/sedes`). Va bajo el middleware `inquilino`: sin
 * organización no hay pantalla. Una sede de otra organización responde 404.
 */
class SedeController extends Controller
{
    public function index(IndexSedeRequest $request, SedeQuery $consulta): View
    {
        $sedes = $consulta->paginar($request->filtros(), $request->porPagina());

        // Petición AJAX del listado dinámico: solo la parcial. Sin JS, la página completa.
        if ($request->ajax()) {
            return view('sedes._tabla', ['sedes' => $sedes]);
        }

        return view('sedes.index', ['sedes' => $sedes]);
    }

    public function papelera(IndexSedeRequest $request, SedeQuery $consulta): View
    {
        Gate::authorize('viewTrash', Sede::class);

        $sedes = $consulta->paginarPapelera($request->filtros(), $request->porPagina());

        if ($request->ajax()) {
            return view('sedes._tabla_papelera', ['sedes' => $sedes]);
        }

        return view('sedes.papelera', ['sedes' => $sedes]);
    }

    public function show(Sede $sede): View
    {
        Gate::authorize('view', $sede);

        return view('sedes.show', ['sede' => $sede]);
    }

    public function create(): View
    {
        Gate::authorize('create', Sede::class);

        return view('sedes.create', ['sede' => new Sede]);
    }

    public function store(StoreSedeRequest $request, SedeService $sedes): RedirectResponse
    {
        $sede = $sedes->crear($request->datos());

        return redirect()->route('sedes.index')->with('ok', "Sede «{$sede->nombre_sede}» creada.");
    }

    public function edit(Sede $sede): View
    {
        Gate::authorize('update', $sede);

        return view('sedes.edit', ['sede' => $sede]);
    }

    public function update(UpdateSedeRequest $request, Sede $sede, SedeService $sedes): RedirectResponse
    {
        $sedes->actualizar($sede, $request->datos());

        return redirect()->route('sedes.show', $sede)->with('ok', "Sede «{$sede->nombre_sede}» actualizada.");
    }

    public function eliminar(Sede $sede): View
    {
        Gate::authorize('delete', $sede);

        // Solo para avisar antes de confirmar: quien hace cumplir la regla es el servicio, bajo su bloqueo.
        return view('sedes.eliminar', ['sede' => $sede, 'enUso' => $sede->eventos()->whereNotIn('id_estado_evento', EstadoEvento::TERMINALES)->count()]);
    }

    public function destroy(Sede $sede, SedeService $sedes): RedirectResponse
    {
        Gate::authorize('delete', $sede);

        $sedes->eliminar($sede);

        return redirect()->route('sedes.index')
            ->with('ok', "Sede «{$sede->nombre_sede}» enviada a la papelera. Podés restaurarla desde ahí.");
    }

    public function restaurar(Sede $sede, SedeService $sedes): RedirectResponse
    {
        Gate::authorize('restore', $sede);

        if (! $sede->trashed()) {
            return redirect()->route('sedes.index')->with('aviso', 'Esa sede ya estaba activa.');
        }

        $sedes->restaurar($sede);

        return redirect()->route('sedes.index')->with('ok', "Sede «{$sede->nombre_sede}» restaurada.");
    }
}
