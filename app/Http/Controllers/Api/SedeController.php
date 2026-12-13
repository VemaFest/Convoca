<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sede\IndexSedeRequest;
use App\Http\Requests\Sede\StoreSedeRequest;
use App\Http\Requests\Sede\UpdateSedeRequest;
use App\Http\Resources\SedeResource;
use App\Models\Sede;
use App\Queries\SedeQuery;
use App\Services\SedeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * API de sedes de la organización del token. Reutiliza la consulta, el servicio y los Form Requests de
 * la interfaz web. Va bajo `inquilino`: un Superadministrador no tiene organización en la API y recibe
 * 409. Una sede de otra organización responde 404.
 */
class SedeController extends Controller
{
    public function index(IndexSedeRequest $request, SedeQuery $consulta): AnonymousResourceCollection
    {
        return SedeResource::collection($consulta->paginar($request->filtros(), $request->porPagina()));
    }

    public function papelera(IndexSedeRequest $request, SedeQuery $consulta): AnonymousResourceCollection
    {
        Gate::authorize('viewTrash', Sede::class);

        return SedeResource::collection($consulta->paginarPapelera($request->filtros(), $request->porPagina()));
    }

    public function show(Sede $sede): SedeResource
    {
        Gate::authorize('view', $sede);

        return new SedeResource($sede);
    }

    public function store(StoreSedeRequest $request, SedeService $sedes): JsonResponse
    {
        return (new SedeResource($sedes->crear($request->validated())))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateSedeRequest $request, Sede $sede, SedeService $sedes): SedeResource
    {
        return new SedeResource($sedes->actualizar($sede, $request->validated()));
    }

    public function destroy(Sede $sede, SedeService $sedes): Response
    {
        Gate::authorize('delete', $sede);

        $sedes->eliminar($sede);

        return response()->noContent();
    }

    /**
     * Restaura una sede de la papelera. Si no está en ella, 404: para la API «restaurar» solo existe
     * sobre lo que está borrado.
     */
    public function restaurar(Sede $sede, SedeService $sedes): SedeResource
    {
        Gate::authorize('restore', $sede);

        abort_unless($sede->trashed(), Response::HTTP_NOT_FOUND);

        return new SedeResource($sedes->restaurar($sede));
    }
}
