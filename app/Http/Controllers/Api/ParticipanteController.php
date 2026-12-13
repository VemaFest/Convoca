<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Participante\IndexParticipanteRequest;
use App\Http\Requests\Participante\StoreParticipanteRequest;
use App\Http\Requests\Participante\UpdateParticipanteRequest;
use App\Http\Resources\ParticipanteResource;
use App\Models\Participante;
use App\Queries\ParticipanteQuery;
use App\Services\ParticipanteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

/**
 * API de participantes de la organización del token. Reutiliza la consulta, el servicio y los Form Requests de la
 * web. `buscar` es el listado: la ruta propia la pide el ERS para el registro de entrada.
 */
class ParticipanteController extends Controller
{
    public function index(IndexParticipanteRequest $request, ParticipanteQuery $consulta): AnonymousResourceCollection
    {
        return $this->coleccion($consulta->paginar($request->filtros(), $request->porPagina()));
    }

    public function papelera(IndexParticipanteRequest $request, ParticipanteQuery $consulta): AnonymousResourceCollection
    {
        Gate::authorize('viewTrash', Participante::class);

        return $this->coleccion($consulta->paginarPapelera($request->filtros(), $request->porPagina()));
    }

    public function show(Participante $participante): ParticipanteResource
    {
        Gate::authorize('view', $participante);

        return new ParticipanteResource($participante);
    }

    public function store(StoreParticipanteRequest $request, ParticipanteService $participantes): JsonResponse
    {
        return (new ParticipanteResource($participantes->crear($request->validated())))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateParticipanteRequest $request, Participante $participante, ParticipanteService $participantes): ParticipanteResource
    {
        return new ParticipanteResource($participantes->actualizar($participante, $request->validated()));
    }

    public function destroy(Participante $participante, ParticipanteService $participantes): Response
    {
        Gate::authorize('delete', $participante);

        $participantes->eliminar($participante);

        return response()->noContent();
    }

    public function restaurar(Participante $participante, ParticipanteService $participantes): ParticipanteResource
    {
        Gate::authorize('restore', $participante);

        abort_unless($participante->trashed(), Response::HTTP_NOT_FOUND);

        return new ParticipanteResource($participantes->restaurar($participante));
    }

    /**
     * @param  LengthAwarePaginator<int, Participante>  $participantes
     */
    private function coleccion(LengthAwarePaginator $participantes): AnonymousResourceCollection
    {
        $participantes->getCollection()->load('sexo');

        return ParticipanteResource::collection($participantes);
    }
}
