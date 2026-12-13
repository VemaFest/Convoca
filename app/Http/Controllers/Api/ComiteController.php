<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comite\IndexComiteRequest;
use App\Http\Requests\Comite\StoreComiteRequest;
use App\Http\Requests\Comite\UpdateComiteRequest;
use App\Http\Resources\ComiteResource;
use App\Models\ComiteEvento;
use App\Models\Evento;
use App\Queries\ComiteQuery;
use App\Services\ComiteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * API de los comités. Reutiliza la consulta, el servicio y los Form Requests de la web.
 */
class ComiteController extends Controller
{
    public function index(IndexComiteRequest $request, Evento $evento, ComiteQuery $consulta): AnonymousResourceCollection
    {
        return ComiteResource::collection($consulta->paginar($evento, $request->filtros(), $request->porPagina()));
    }

    public function papelera(IndexComiteRequest $request, Evento $evento, ComiteQuery $consulta): AnonymousResourceCollection
    {
        Gate::authorize('viewTrash', ComiteEvento::class);

        return ComiteResource::collection($consulta->paginarPapelera($evento, $request->filtros(), $request->porPagina()));
    }

    public function show(ComiteEvento $comite): ComiteResource
    {
        Gate::authorize('view', $comite);

        return new ComiteResource($comite);
    }

    public function store(StoreComiteRequest $request, Evento $evento, ComiteService $comites): JsonResponse
    {
        $comite = $comites->crear($evento, $request->validated());

        return (new ComiteResource($comite))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateComiteRequest $request, ComiteEvento $comite, ComiteService $comites): ComiteResource
    {
        return new ComiteResource($comites->actualizar($comite, $request->validated()));
    }

    public function destroy(ComiteEvento $comite, ComiteService $comites): Response
    {
        Gate::authorize('delete', $comite);

        $comites->eliminar($comite);

        return response()->noContent();
    }

    public function restaurar(ComiteEvento $comite, ComiteService $comites): ComiteResource
    {
        Gate::authorize('restore', $comite);

        abort_unless($comite->trashed(), Response::HTTP_NOT_FOUND);

        return new ComiteResource($comites->restaurar($comite));
    }
}
