<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organizacion\StoreOrganizacionRequest;
use App\Models\ModalidadCobro;
use App\Models\Organizacion;
use App\Models\Plan;
use App\Services\OrganizacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrganizacionController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', Organizacion::class);

        return view('organizaciones.create', $this->opciones() + ['organizacion' => new Organizacion(['activa' => true])]);
    }

    public function store(StoreOrganizacionRequest $request, OrganizacionService $organizaciones): RedirectResponse
    {
        $organizacion = $organizaciones->crear($request->validated());

        // Hasta que exista el listado (siguiente commit), se vuelve al formulario.
        return redirect()
            ->route('organizaciones.create')
            ->with('ok', "Organización «{$organizacion->nombre_organizacion}» creada.");
    }

    /**
     * Los planes y modalidades que ofrece el formulario.
     *
     * @return array<string, mixed>
     */
    private function opciones(): array
    {
        return [
            'planes' => Plan::orderBy('nombre_plan')->get(),
            'modalidades' => ModalidadCobro::orderBy('id_modalidad')->get(),
        ];
    }
}
