<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Participante\StoreParticipanteRequest;
use App\Models\Participante;
use App\Models\Sexo;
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
    public function create(): View
    {
        Gate::authorize('create', Participante::class);

        return view('participantes.create', ['participante' => new Participante, 'sexos' => $this->sexos()]);
    }

    public function store(StoreParticipanteRequest $request, ParticipanteService $participantes): RedirectResponse
    {
        $participante = $participantes->crear($request->validated());

        return redirect()->route('participantes.create')->with('ok', "Participante «{$participante->nombreCompleto()}» registrado.");
    }

    /**
     * @return Collection<int, string>
     */
    private function sexos(): Collection
    {
        return Sexo::query()->orderBy('id_sexo')->pluck('nombre_sexo', 'id_sexo');
    }
}
