<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plan\IndexPlanRequest;
use App\Http\Requests\Plan\StorePlanRequest;
use App\Http\Requests\Plan\UpdatePlanRequest;
use App\Models\Plan;
use App\Queries\PlanQuery;
use App\Services\PlanService;
use App\Support\Dialogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(IndexPlanRequest $request, PlanQuery $consulta): View
    {
        $planes = $consulta->paginar($request->filtros(), $request->porPagina());

        // Lo que el listado muestra además de la fila: precios por modalidad y cuántas organizaciones lo usan.
        $planes->getCollection()->load('tarifas.modalidad')->loadCount('organizaciones');

        // Petición AJAX del listado dinámico: solo la parcial. Sin JS, la página completa.
        if ($request->ajax()) {
            return view('planes._tabla', ['planes' => $planes]);
        }

        return view('planes.index', ['planes' => $planes]);
    }

    public function papelera(IndexPlanRequest $request, PlanQuery $consulta): View
    {
        Gate::authorize('viewTrash', Plan::class);

        $planes = $consulta->paginarPapelera($request->filtros(), $request->porPagina());

        if ($request->ajax()) {
            return view('planes._tabla_papelera', ['planes' => $planes]);
        }

        return view('planes.papelera', ['planes' => $planes]);
    }

    public function show(Plan $plan): View
    {
        Gate::authorize('view', $plan);

        return view('planes.show', [
            'plan' => $plan->load('tarifas.modalidad'),
            'organizaciones' => $plan->organizaciones()->orderBy('nombre_organizacion')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Plan::class);

        return view('planes.create', ['plan' => new Plan]);
    }

    public function edit(Plan $plan): View
    {
        Gate::authorize('update', $plan);

        return view('planes.edit', ['plan' => $plan, 'usan' => $plan->organizaciones()->count()]);
    }

    public function update(UpdatePlanRequest $request, Plan $plan, PlanService $planes): RedirectResponse
    {
        $planes->actualizar($plan, $request->validated());

        return redirect()
            ->route('planes.show', $plan)
            ->with('ok', "Plan «{$plan->nombre_plan}» actualizado.");
    }

    public function store(StorePlanRequest $request, PlanService $planes): RedirectResponse
    {
        $plan = $planes->crear($request->validated());

        // Sin tarifa el plan no se puede asignar: el alta continúa en sus tarifas.
        return redirect()
            ->route('planes.tarifas.index', $plan)
            ->with('ok', "Plan «{$plan->nombre_plan}» creado.")
            ->with(Dialogo::NAVEGAR, true);
    }

    public function eliminar(Plan $plan): View
    {
        Gate::authorize('delete', $plan);

        return view('planes.eliminar', ['plan' => $plan, 'organizaciones' => $plan->organizaciones()->orderBy('nombre_organizacion')->get()]);
    }

    public function destroy(Plan $plan, PlanService $planes): RedirectResponse
    {
        Gate::authorize('delete', $plan);

        $planes->eliminar($plan);

        return redirect()
            ->route('planes.index')
            ->with('ok', "Plan «{$plan->nombre_plan}» enviado a la papelera. Podés restaurarlo desde ahí.");
    }

    public function restaurar(Plan $plan, PlanService $planes): RedirectResponse
    {
        Gate::authorize('restore', $plan);

        if (! $plan->trashed()) {
            return redirect()->route('planes.show', $plan)->with('aviso', 'Ese plan ya estaba activo.');
        }

        $planes->restaurar($plan);

        return redirect()
            ->route('planes.show', $plan)
            ->with('ok', "Plan «{$plan->nombre_plan}» restaurado.");
    }
}
