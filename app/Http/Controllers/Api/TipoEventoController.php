<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TipoEvento\IndexTipoEventoRequest;
use App\Http\Requests\TipoEvento\StoreTipoEventoRequest;
use App\Http\Requests\TipoEvento\UpdateTipoEventoRequest;
use App\Http\Resources\TipoEventoResource;
use App\Models\TipoEvento;
use App\Queries\TipoEventoQuery;
use App\Services\TipoEventoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * API de tipos de evento de la organización del token. Reutiliza la consulta, el servicio y los Form
 * Requests de la interfaz web. Va bajo `inquilino`: un Superadministrador no tiene organización en la
 * API y recibe 409. Un tipo de otra organización responde 404.
 */
class TipoEventoController extends Controller
{
    public function index(IndexTipoEventoRequest $request, TipoEventoQuery $consulta): AnonymousResourceCollection
    {
        return TipoEventoResource::collection($consulta->paginar($request->filtros(), $request->porPagina()));
    }

    public function papelera(IndexTipoEventoRequest $request, TipoEventoQuery $consulta): AnonymousResourceCollection
    {
        Gate::authorize('viewTrash', TipoEvento::class);

        return TipoEventoResource::collection($consulta->paginarPapelera($request->filtros(), $request->porPagina()));
    }

    public function show(TipoEvento $tipo_evento): TipoEventoResource
    {
        Gate::authorize('viewAny', TipoEvento::class);

        return new TipoEventoResource($tipo_evento);
    }

    public function store(StoreTipoEventoRequest $request, TipoEventoService $tipos): JsonResponse
    {
        return (new TipoEventoResource($tipos->crear($request->validated())))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateTipoEventoRequest $request, TipoEvento $tipo_evento, TipoEventoService $tipos): TipoEventoResource
    {
        return new TipoEventoResource($tipos->actualizar($tipo_evento, $request->validated()));
    }

    public function destroy(TipoEvento $tipo_evento, TipoEventoService $tipos): Response
    {
        Gate::authorize('delete', $tipo_evento);

        $tipos->eliminar($tipo_evento);

        return response()->noContent();
    }

    /**
     * Restaura un tipo de la papelera. Si no está en ella, 404: para la API «restaurar» solo existe
     * sobre lo que está borrado.
     */
    public function restaurar(TipoEvento $tipo_evento, TipoEventoService $tipos): TipoEventoResource
    {
        Gate::authorize('restore', $tipo_evento);

        abort_unless($tipo_evento->trashed(), Response::HTTP_NOT_FOUND);

        return new TipoEventoResource($tipos->restaurar($tipo_evento));
    }
}
