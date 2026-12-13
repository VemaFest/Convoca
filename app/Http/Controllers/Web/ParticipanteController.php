<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Participante\IndexParticipanteRequest;
use App\Http\Requests\Participante\StoreParticipanteRequest;
use App\Http\Requests\Participante\UpdateParticipanteRequest;
use App\Models\Participante;
use App\Models\Sexo;
use App\Queries\ParticipanteQuery;
use App\Services\LimiteDelPlan;
use App\Services\ParticipanteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Participantes de la organización en la que se actúa (`/participantes`). Va bajo el middleware `inquilino`.
 * Uno de otra organización responde 404.
 */
class ParticipanteController extends Controller
{
    public function index(IndexParticipanteRequest $request, ParticipanteQuery $consulta): View
    {
        $participantes = $consulta->paginar($request->filtros(), $request->porPagina());

        // Petición AJAX del listado dinámico: solo la parcial. Sin JS, la página completa.
        if ($request->ajax()) {
            return view('participantes._tabla', ['participantes' => $participantes]);
        }

        return view('participantes.index', ['participantes' => $participantes, 'sexos' => $this->sexos()]);
    }

    public function create(LimiteDelPlan $limite): View
    {
        Gate::authorize('create', Participante::class);

        // Se avisa antes de llenar el formulario; quien lo hace cumplir es el servicio al guardar.
        return view('participantes.create', ['participante' => new Participante, 'sexos' => $this->sexos(), 'avisoDelPlan' => $limite->avisoDeParticipantes()]);
    }

    public function store(StoreParticipanteRequest $request, ParticipanteService $participantes): RedirectResponse
    {
        $participante = $participantes->crear($request->validated());

        return redirect()->route('participantes.index')->with('ok', "Participante «{$participante->nombreCompleto()}» registrado.");
    }

    public function show(Participante $participante): View
    {
        Gate::authorize('view', $participante);

        return view('participantes.show', ['participante' => $participante->load('sexo')]);
    }

    public function edit(Participante $participante): View
    {
        Gate::authorize('update', $participante);

        return view('participantes.edit', ['participante' => $participante, 'sexos' => $this->sexos()]);
    }

    public function update(UpdateParticipanteRequest $request, Participante $participante, ParticipanteService $participantes): RedirectResponse
    {
        $participantes->actualizar($participante, $request->validated());

        return redirect()->route('participantes.index')->with('ok', "Participante «{$participante->nombreCompleto()}» actualizado.");
    }

    public function eliminar(Participante $participante): View
    {
        Gate::authorize('delete', $participante);

        return view('participantes.eliminar', ['participante' => $participante]);
    }

    public function destroy(Participante $participante, ParticipanteService $participantes): RedirectResponse
    {
        Gate::authorize('delete', $participante);

        $participantes->eliminar($participante);

        return redirect()->route('participantes.index')
            ->with('ok', "Participante «{$participante->nombreCompleto()}» enviado a la papelera. Podés restaurarlo desde ahí.");
    }

    public function papelera(IndexParticipanteRequest $request, ParticipanteQuery $consulta): View
    {
        Gate::authorize('viewTrash', Participante::class);

        $participantes = $consulta->paginarPapelera($request->filtros(), $request->porPagina());

        if ($request->ajax()) {
            return view('participantes._tabla_papelera', ['participantes' => $participantes]);
        }

        return view('participantes.papelera', ['participantes' => $participantes, 'sexos' => $this->sexos()]);
    }

    public function restaurar(Participante $participante, ParticipanteService $participantes): RedirectResponse
    {
        Gate::authorize('restore', $participante);

        if (! $participante->trashed()) {
            return redirect()->route('participantes.index')->with('aviso', 'Ese participante ya estaba activo.');
        }

        $participantes->restaurar($participante);

        return redirect()->route('participantes.index')->with('ok', "Participante «{$participante->nombreCompleto()}» restaurado.");
    }

    /**
     * @return Collection<int, string>
     */
    private function sexos(): Collection
    {
        return Sexo::query()->orderBy('id_sexo')->pluck('nombre_sexo', 'id_sexo');
    }
}
