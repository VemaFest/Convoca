<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organizacion\CambiarEstadoOrganizacionRequest;
use App\Http\Requests\Organizacion\IndexOrganizacionRequest;
use App\Http\Requests\Organizacion\StoreOrganizacionRequest;
use App\Http\Requests\Organizacion\UpdateOrganizacionRequest;
use App\Models\ModalidadCobro;
use App\Models\Organizacion;
use App\Models\Plan;
use App\Queries\OrganizacionQuery;
use App\Services\OrganizacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrganizacionController extends Controller
{
    public function index(IndexOrganizacionRequest $request, OrganizacionQuery $consulta): View
    {
        $organizaciones = $consulta->paginar($request->filtros(), $request->porPagina());

        // Petición AJAX del listado dinámico: solo la parcial. Sin JS, la página completa.
        if ($request->ajax()) {
            return view('organizaciones._tabla', ['organizaciones' => $organizaciones]);
        }

        return view('organizaciones.index', ['organizaciones' => $organizaciones, 'planes' => Plan::orderBy('nombre_plan')->get()]);
    }

    public function create(): View
    {
        Gate::authorize('create', Organizacion::class);

        return view('organizaciones.create', $this->opciones() + ['organizacion' => new Organizacion(['activa' => true])]);
    }

    public function edit(Organizacion $organizacion): View
    {
        Gate::authorize('update', $organizacion);

        return view('organizaciones.edit', $this->opciones() + ['organizacion' => $organizacion]);
    }

    public function update(UpdateOrganizacionRequest $request, Organizacion $organizacion, OrganizacionService $organizaciones): RedirectResponse
    {
        $organizaciones->actualizar($organizacion, $request->validated());

        return redirect()
            ->route('organizaciones.index')
            ->with('ok', "Organización «{$organizacion->nombre_organizacion}» actualizada.");
    }

    public function suspender(Organizacion $organizacion): View
    {
        Gate::authorize('cambiarEstado', $organizacion);

        return view('organizaciones.suspender', ['organizacion' => $organizacion]);
    }

    public function estado(CambiarEstadoOrganizacionRequest $request, Organizacion $organizacion, OrganizacionService $organizaciones): RedirectResponse
    {
        $activa = $request->boolean('activa');
        $cambio = $organizaciones->cambiarEstado($organizacion, $activa);
        $nombre = $organizacion->nombre_organizacion;

        if (! $cambio) {
            return redirect()->route('organizaciones.index')
                ->with('aviso', $activa ? "«{$nombre}» ya estaba activa." : "«{$nombre}» ya estaba suspendida.");
        }

        return redirect()->route('organizaciones.index')
            ->with('ok', $activa ? "Organización «{$nombre}» activada." : "Organización «{$nombre}» suspendida. Sus usuarios no podrán entrar hasta que la actives.");
    }

    public function store(StoreOrganizacionRequest $request, OrganizacionService $organizaciones): RedirectResponse
    {
        $organizacion = $organizaciones->crear($request->validated());

        return redirect()
            ->route('organizaciones.index')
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
