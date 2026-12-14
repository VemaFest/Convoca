<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\PlanTarifa\IndexPlanTarifaRequest;
use App\Http\Requests\PlanTarifa\StorePlanTarifaRequest;
use App\Http\Requests\PlanTarifa\UpdatePlanTarifaRequest;
use App\Models\ModalidadCobro;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Queries\PlanTarifaQuery;
use App\Services\PlanTarifaService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Tarifas de un plan. Siempre anidadas en planes/{plan}: no hay listado global.
 */
class PlanTarifaController extends Controller
{
    public function index(IndexPlanTarifaRequest $request, Plan $plan, PlanTarifaQuery $consulta): View
    {
        $tarifas = $consulta->paginar($plan, $request->filtros(), $request->porPagina());

        // Petición AJAX del listado dinámico: solo la parcial. Sin JS, la página completa.
        if ($request->ajax()) {
            return view('planes.tarifas._tabla', ['plan' => $plan, 'tarifas' => $tarifas]);
        }

        return view('planes.tarifas.index', [
            'plan' => $plan,
            'tarifas' => $tarifas,
            'hayModalidadesLibres' => $this->modalidadesLibres($plan)->isNotEmpty(),
        ]);
    }

    public function papelera(IndexPlanTarifaRequest $request, Plan $plan, PlanTarifaQuery $consulta): View
    {
        Gate::authorize('viewTrash', PlanTarifa::class);

        $tarifas = $consulta->paginarPapelera($plan, $request->filtros(), $request->porPagina());

        if ($request->ajax()) {
            return view('planes.tarifas._tabla_papelera', ['plan' => $plan, 'tarifas' => $tarifas]);
        }

        return view('planes.tarifas.papelera', ['plan' => $plan, 'tarifas' => $tarifas]);
    }

    public function create(Plan $plan): View
    {
        Gate::authorize('create', PlanTarifa::class);

        return view('planes.tarifas.create', [
            'plan' => $plan,
            'tarifa' => new PlanTarifa,
            'modalidades' => $this->modalidadesLibres($plan),
        ]);
    }

    public function store(StorePlanTarifaRequest $request, Plan $plan, PlanTarifaService $tarifas): RedirectResponse
    {
        $tarifa = $tarifas->crear($plan, $request->validated());

        return redirect()
            ->route('planes.tarifas.index', $plan)
            ->with('ok', "Tarifa «{$tarifa->modalidad->nombre_modalidad}» agregada al plan «{$plan->nombre_plan}».");
    }

    public function edit(Plan $plan, PlanTarifa $tarifa): View
    {
        Gate::authorize('update', $tarifa);

        return view('planes.tarifas.edit', ['plan' => $plan, 'tarifa' => $tarifa->load('modalidad'), 'usan' => $tarifa->organizacionesQueLaUsan()->count()]);
    }

    public function update(UpdatePlanTarifaRequest $request, Plan $plan, PlanTarifa $tarifa, PlanTarifaService $tarifas): RedirectResponse
    {
        $tarifas->actualizar($tarifa, $request->validated());

        return redirect()
            ->route('planes.tarifas.index', $plan)
            ->with('ok', "Tarifa «{$tarifa->modalidad->nombre_modalidad}» actualizada.");
    }

    public function eliminar(Plan $plan, PlanTarifa $tarifa): View
    {
        Gate::authorize('delete', $tarifa);

        return view('planes.tarifas.eliminar', ['plan' => $plan, 'tarifa' => $tarifa->load('modalidad'), 'usan' => $tarifa->organizacionesQueLaUsan()->count()]);
    }

    public function destroy(Plan $plan, PlanTarifa $tarifa, PlanTarifaService $tarifas): RedirectResponse
    {
        Gate::authorize('delete', $tarifa);

        $tarifas->eliminar($tarifa);

        return redirect()
            ->route('planes.tarifas.index', $plan)
            ->with('ok', "Tarifa «{$tarifa->modalidad->nombre_modalidad}» enviada a la papelera. Podés restaurarla desde ahí.");
    }

    public function restaurar(Plan $plan, PlanTarifa $tarifa, PlanTarifaService $tarifas): RedirectResponse
    {
        Gate::authorize('restore', $tarifa);

        if (! $tarifa->trashed()) {
            return redirect()->route('planes.tarifas.index', $plan)->with('aviso', 'Esa tarifa ya estaba activa.');
        }

        $tarifas->restaurar($tarifa);

        return redirect()
            ->route('planes.tarifas.index', $plan)
            ->with('ok', "Tarifa «{$tarifa->modalidad->nombre_modalidad}» restaurada.");
    }

    /**
     * Modalidades en las que el plan todavía no tiene tarifa. Cuenta también las
     * tarifas de la papelera: el UNIQUE de la base no las distingue.
     *
     * @return Collection<int, ModalidadCobro>
     */
    private function modalidadesLibres(Plan $plan)
    {
        $usadas = $plan->tarifas()->withTrashed()->pluck('id_modalidad');

        return ModalidadCobro::whereNotIn('id_modalidad', $usadas)->orderBy('id_modalidad')->get();
    }
}
