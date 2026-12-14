<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Participante\ImportarParticipantesRequest;
use App\Models\Participante;
use App\Services\ImportarParticipantesService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** La pantalla de importar participantes (RF-M2-08). El informe de filas se muestra en la misma respuesta. */
class ImportarParticipantesController extends Controller
{
    public function create(): View
    {
        Gate::authorize('importar', Participante::class);

        return view('participantes.importar', ['informe' => null]);
    }

    public function store(ImportarParticipantesRequest $request, ImportarParticipantesService $importar): View
    {
        return view('participantes.importar', ['informe' => $importar->importar($request->file('archivo'))]);
    }
}
