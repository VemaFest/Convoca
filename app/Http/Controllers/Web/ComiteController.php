<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comite\IndexComiteRequest;
use App\Http\Requests\Comite\StoreComiteRequest;
use App\Models\ComiteEvento;
use App\Models\Evento;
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

    public function show(ComiteEvento $comite): View
    {
        Gate::authorize('view', $comite);

        return view('comites.show', ['comite' => $comite, 'evento' => $comite->evento]);
    }
}
