<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PlanTarifa\IndexPlanTarifaRequest;
use App\Http\Requests\PlanTarifa\StorePlanTarifaRequest;
use App\Http\Requests\PlanTarifa\UpdatePlanTarifaRequest;
use App\Http\Resources\PlanTarifaResource;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Queries\PlanTarifaQuery;
use App\Services\PlanTarifaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * API de las tarifas de un plan. Siempre anidada en /planes/{plan}: no hay
 * listado global. Reutiliza la consulta, el servicio y los Form Requests de la web.
 */
class PlanTarifaController extends Controller
{
    public function index(IndexPlanTarifaRequest $request, Plan $plan, PlanTarifaQuery $consulta): AnonymousResourceCollection
    {
        return PlanTarifaResource::collection($consulta->paginar($plan, $request->filtros(), $request->porPagina()));
    }

    public function papelera(IndexPlanTarifaRequest $request, Plan $plan, PlanTarifaQuery $consulta): AnonymousResourceCollection
    {
        Gate::authorize('viewTrash', PlanTarifa::class);

        return PlanTarifaResource::collection($consulta->paginarPapelera($plan, $request->filtros(), $request->porPagina()));
    }

    public function show(Plan $plan, PlanTarifa $tarifa): PlanTarifaResource
    {
        Gate::authorize('view', $tarifa);

        return new PlanTarifaResource($tarifa->load('modalidad'));
    }

    public function store(StorePlanTarifaRequest $request, Plan $plan, PlanTarifaService $tarifas): JsonResponse
    {
        return (new PlanTarifaResource($tarifas->crear($plan, $request->validated())->load('modalidad')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdatePlanTarifaRequest $request, Plan $plan, PlanTarifa $tarifa, PlanTarifaService $tarifas): PlanTarifaResource
    {
        return new PlanTarifaResource($tarifas->actualizar($tarifa, $request->validated())->load('modalidad'));
    }

    public function destroy(Plan $plan, PlanTarifa $tarifa, PlanTarifaService $tarifas): Response
    {
        Gate::authorize('delete', $tarifa);

        $tarifas->eliminar($tarifa);

        return response()->noContent();
    }

    /**
     * Restaura una tarifa de la papelera. Si no está en ella, 404.
     */
    public function restaurar(Plan $plan, PlanTarifa $tarifa, PlanTarifaService $tarifas): PlanTarifaResource
    {
        Gate::authorize('restore', $tarifa);

        abort_unless($tarifa->trashed(), Response::HTTP_NOT_FOUND);

        return new PlanTarifaResource($tarifas->restaurar($tarifa)->load('modalidad'));
    }
}
