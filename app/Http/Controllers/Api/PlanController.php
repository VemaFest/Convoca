<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plan\IndexPlanRequest;
use App\Http\Requests\Plan\StorePlanRequest;
use App\Http\Requests\Plan\UpdatePlanRequest;
use App\Http\Resources\PlanResource;
use App\Models\Plan;
use App\Queries\PlanQuery;
use App\Services\PlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * API de planes. Reutiliza las consultas, los servicios y los Form Requests de
 * la interfaz web: las reglas no se duplican entre SSR y API.
 */
class PlanController extends Controller
{
    public function index(IndexPlanRequest $request, PlanQuery $consulta): AnonymousResourceCollection
    {
        return PlanResource::collection($consulta->paginar($request->filtros(), $request->porPagina()));
    }

    public function papelera(IndexPlanRequest $request, PlanQuery $consulta): AnonymousResourceCollection
    {
        Gate::authorize('viewTrash', Plan::class);

        return PlanResource::collection($consulta->paginarPapelera($request->filtros(), $request->porPagina()));
    }

    public function show(Plan $plan): PlanResource
    {
        Gate::authorize('view', $plan);

        return new PlanResource($plan);
    }

    public function store(StorePlanRequest $request, PlanService $planes): JsonResponse
    {
        return (new PlanResource($planes->crear($request->validated())))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdatePlanRequest $request, Plan $plan, PlanService $planes): PlanResource
    {
        return new PlanResource($planes->actualizar($plan, $request->validated()));
    }

    public function destroy(Plan $plan, PlanService $planes): Response
    {
        Gate::authorize('delete', $plan);

        $planes->eliminar($plan);

        return response()->noContent();
    }

    /**
     * Restaura un plan de la papelera. Si no está en ella, 404: para la API
     * «restaurar» solo existe sobre lo que está borrado.
     */
    public function restaurar(Plan $plan, PlanService $planes): PlanResource
    {
        Gate::authorize('restore', $plan);

        abort_unless($plan->trashed(), Response::HTTP_NOT_FOUND);

        return new PlanResource($planes->restaurar($plan));
    }
}
