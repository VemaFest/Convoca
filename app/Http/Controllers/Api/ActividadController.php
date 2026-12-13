<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Actividad\IndexActividadRequest;
use App\Http\Requests\Actividad\StoreActividadRequest;
use App\Http\Requests\Actividad\UpdateActividadRequest;
use App\Http\Resources\ActividadResource;
use App\Models\ActividadEvento;
use App\Models\Evento;
use App\Queries\ActividadQuery;
use App\Services\ActividadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * API de la agenda, siempre a través del evento. Reutiliza la consulta, el servicio y los Form Requests de la web.
 */
class ActividadController extends Controller
{
    public function index(IndexActividadRequest $request, Evento $evento, ActividadQuery $consulta): AnonymousResourceCollection
    {
        return ActividadResource::collection($consulta->paginar($evento, $request->filtros(), $request->porPagina()));
    }

    public function papelera(IndexActividadRequest $request, Evento $evento, ActividadQuery $consulta): AnonymousResourceCollection
    {
        Gate::authorize('viewTrash', ActividadEvento::class);

        return ActividadResource::collection($consulta->paginarPapelera($evento, $request->filtros(), $request->porPagina()));
    }

    public function show(Evento $evento, ActividadEvento $actividad): ActividadResource
    {
        Gate::authorize('view', $actividad);

        return new ActividadResource($actividad->setRelation('evento', $evento));
    }

    public function store(StoreActividadRequest $request, Evento $evento, ActividadService $actividades): JsonResponse
    {
        $actividad = $actividades->crear($evento, $request->validated())->setRelation('evento', $evento);

        return (new ActividadResource($actividad))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateActividadRequest $request, Evento $evento, ActividadEvento $actividad, ActividadService $actividades): ActividadResource
    {
        return new ActividadResource($actividades->actualizar($actividad->setRelation('evento', $evento), $request->validated()));
    }

    public function destroy(Evento $evento, ActividadEvento $actividad, ActividadService $actividades): Response
    {
        Gate::authorize('delete', $actividad);

        $actividades->eliminar($actividad->setRelation('evento', $evento));

        return response()->noContent();
    }

    public function restaurar(Evento $evento, ActividadEvento $actividad, ActividadService $actividades): ActividadResource
    {
        Gate::authorize('restore', $actividad);

        abort_unless($actividad->trashed(), Response::HTTP_NOT_FOUND);

        return new ActividadResource($actividades->restaurar($actividad->setRelation('evento', $evento)));
    }
}
