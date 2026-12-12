<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plan\StorePlanRequest;
use App\Models\Plan;
use App\Services\PlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', Plan::class);

        return view('planes.create', ['plan' => new Plan]);
    }

    public function store(StorePlanRequest $request, PlanService $planes): RedirectResponse
    {
        $plan = $planes->crear($request->validated());

        // Hasta que exista el listado (siguiente commit), se vuelve al formulario.
        return redirect()
            ->route('planes.create')
            ->with('ok', "Plan «{$plan->nombre_plan}» creado.");
    }
}
