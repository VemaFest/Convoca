<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Participante\ImportarParticipantesRequest;
use App\Services\ImportarParticipantesService;
use Illuminate\Http\JsonResponse;

/** Importar participantes por la API: cuántas filas entraron y por qué no las demás (RF-M2-08). */
class ImportarParticipantesController extends Controller
{
    public function __invoke(ImportarParticipantesRequest $request, ImportarParticipantesService $importar): JsonResponse
    {
        return response()->json($importar->importar($request->file('archivo')));
    }
}
