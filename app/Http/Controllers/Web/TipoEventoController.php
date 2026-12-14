<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\TipoEvento\IndexTipoEventoRequest;
use App\Http\Requests\TipoEvento\StoreTipoEventoRequest;
use App\Http\Requests\TipoEvento\UpdateTipoEventoRequest;
use App\Models\EstadoEvento;
use App\Models\TipoEvento;
use App\Queries\TipoEventoQuery;
use App\Services\TipoEventoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Tipos de evento de la organización en la que se actúa (`/configuracion/tipos-evento`). Va bajo el
 * middleware `inquilino`: sin organización no hay pantalla. Un tipo de otra organización responde 404.
 */
class TipoEventoController extends Controller
{
    public function index(IndexTipoEventoRequest $request, TipoEventoQuery $consulta): View
    {
        $tipos = $consulta->paginar($request->filtros(), $request->porPagina());
        $tipos->getCollection()->loadCount('eventos');

        // Petición AJAX del listado dinámico: solo la parcial. Sin JS, la página completa.
        if ($request->ajax()) {
            return view('tipos-evento._tabla', ['tipos' => $tipos]);
        }

        return view('tipos-evento.index', ['tipos' => $tipos]);
    }

    public function papelera(IndexTipoEventoRequest $request, TipoEventoQuery $consulta): View
    {
        Gate::authorize('viewTrash', TipoEvento::class);

        $tipos = $consulta->paginarPapelera($request->filtros(), $request->porPagina());

        if ($request->ajax()) {
            return view('tipos-evento._tabla_papelera', ['tipos' => $tipos]);
        }

        return view('tipos-evento.papelera', ['tipos' => $tipos]);
    }

    public function create(): View
    {
        Gate::authorize('create', TipoEvento::class);

        return view('tipos-evento.create', ['tipo' => new TipoEvento]);
    }

    public function store(StoreTipoEventoRequest $request, TipoEventoService $tipos): RedirectResponse
    {
        $tipo = $tipos->crear($request->validated());

        return redirect()->route('tipos-evento.index')->with('ok', "Tipo de evento «{$tipo->nombre_tipo_evento}» creado.");
    }

    public function edit(TipoEvento $tipo_evento): View
    {
        Gate::authorize('update', $tipo_evento);

        return view('tipos-evento.edit', ['tipo' => $tipo_evento]);
    }

    public function update(UpdateTipoEventoRequest $request, TipoEvento $tipo_evento, TipoEventoService $tipos): RedirectResponse
    {
        $tipos->actualizar($tipo_evento, $request->validated());

        return redirect()->route('tipos-evento.index')->with('ok', "Tipo de evento «{$tipo_evento->nombre_tipo_evento}» actualizado.");
    }

    public function eliminar(TipoEvento $tipo_evento): View
    {
        Gate::authorize('delete', $tipo_evento);

        // Solo para avisar antes de confirmar: quien hace cumplir la regla es el servicio, bajo su bloqueo.
        return view('tipos-evento.eliminar', ['tipo' => $tipo_evento, 'enUso' => $tipo_evento->eventos()->whereNotIn('id_estado_evento', EstadoEvento::TERMINALES)->count()]);
    }

    public function destroy(TipoEvento $tipo_evento, TipoEventoService $tipos): RedirectResponse
    {
        Gate::authorize('delete', $tipo_evento);

        $tipos->eliminar($tipo_evento);

        return redirect()->route('tipos-evento.index')
            ->with('ok', "Tipo de evento «{$tipo_evento->nombre_tipo_evento}» enviado a la papelera. Podés restaurarlo desde ahí.");
    }

    public function restaurar(TipoEvento $tipo_evento, TipoEventoService $tipos): RedirectResponse
    {
        Gate::authorize('restore', $tipo_evento);

        if (! $tipo_evento->trashed()) {
            return redirect()->route('tipos-evento.index')->with('aviso', 'Ese tipo de evento ya estaba activo.');
        }

        $tipos->restaurar($tipo_evento);

        return redirect()->route('tipos-evento.index')->with('ok', "Tipo de evento «{$tipo_evento->nombre_tipo_evento}» restaurado.");
    }
}
