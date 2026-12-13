<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organizacion\CambiarEstadoOrganizacionRequest;
use App\Http\Requests\Organizacion\IndexOrganizacionRequest;
use App\Http\Requests\Organizacion\StoreOrganizacionRequest;
use App\Http\Requests\Organizacion\UpdateOrganizacionRequest;
use App\Models\Organizacion;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Queries\OrganizacionQuery;
use App\Services\OrganizacionService;
use App\Support\Dialogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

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

        return view('organizaciones.create', $this->opciones(null) + ['organizacion' => new Organizacion(['activa' => true])]);
    }

    public function edit(Organizacion $organizacion): View
    {
        Gate::authorize('update', $organizacion);

        return view('organizaciones.edit', $this->opciones($organizacion) + ['organizacion' => $organizacion]);
    }

    public function update(UpdateOrganizacionRequest $request, Organizacion $organizacion, OrganizacionService $organizaciones): RedirectResponse
    {
        $organizaciones->actualizar($organizacion, $request->validated());

        return redirect()
            ->route('organizaciones.index')
            ->with('ok', "Organización «{$organizacion->nombre_organizacion}» actualizada.");
    }

    public function papelera(IndexOrganizacionRequest $request, OrganizacionQuery $consulta): View
    {
        Gate::authorize('viewTrash', Organizacion::class);

        $organizaciones = $consulta->paginarPapelera($request->filtros(), $request->porPagina());

        if ($request->ajax()) {
            return view('organizaciones._tabla_papelera', ['organizaciones' => $organizaciones]);
        }

        return view('organizaciones.papelera', ['organizaciones' => $organizaciones, 'planes' => Plan::orderBy('nombre_plan')->get()]);
    }

    public function eliminar(Organizacion $organizacion): View
    {
        Gate::authorize('delete', $organizacion);

        return view('organizaciones.eliminar', ['organizacion' => $organizacion]);
    }

    public function destroy(Organizacion $organizacion, OrganizacionService $organizaciones): RedirectResponse
    {
        Gate::authorize('delete', $organizacion);

        $organizaciones->eliminar($organizacion);

        return redirect()
            ->route('organizaciones.index')
            ->with('ok', "Organización «{$organizacion->nombre_organizacion}» enviada a la papelera. Podés restaurarla desde ahí.");
    }

    public function restaurar(Organizacion $organizacion, OrganizacionService $organizaciones): RedirectResponse
    {
        Gate::authorize('restore', $organizacion);

        if (! $organizacion->trashed()) {
            return redirect()->route('organizaciones.index')->with('aviso', 'Esa organización ya estaba activa.');
        }

        $organizaciones->restaurar($organizacion);

        return redirect()
            ->route('organizaciones.index')
            ->with('ok', "Organización «{$organizacion->nombre_organizacion}» restaurada.");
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

    /**
     * No redirige: la contraseña generada se muestra en la respuesta de este mismo envío y no se guarda (RN-32).
     */
    public function store(StoreOrganizacionRequest $request, OrganizacionService $organizaciones): Response
    {
        $creada = $organizaciones->crear($request->validated());

        return Dialogo::panel(
            view('organizaciones.credenciales', ['creada' => $creada]),
            "Organización «{$creada->organizacion->nombre_organizacion}» creada.",
        );
    }

    /**
     * Las tarifas que ofrece el formulario, en un solo selector: solo existen los pares que se pueden elegir.
     * Al editar se agrega el par actual aunque su tarifa (o su plan) se haya mandado a la papelera después,
     * marcado como retirado: si no, cambiarle el nombre a la organización dejaría el selector sin su valor.
     *
     * @return array{tarifas: array<int, array{valor: string, etiqueta: string}>}
     */
    private function opciones(?Organizacion $organizacion): array
    {
        $tarifas = PlanTarifa::with(['plan', 'modalidad'])->whereHas('plan')->whereHas('modalidad')
            ->orderBy('id_plan')->orderBy('id_modalidad')->get();

        $opciones = $tarifas->map(fn (PlanTarifa $tarifa) => ['valor' => $tarifa->valorDelPar(), 'etiqueta' => $tarifa->etiqueta()])->all();

        $actual = $organizacion?->tarifa();

        if ($actual !== null && ! $tarifas->contains(fn (PlanTarifa $tarifa) => $tarifa->valorDelPar() === $actual->valorDelPar())) {
            $actual->setRelation('plan', $organizacion->plan)->setRelation('modalidad', $organizacion->modalidad);
            array_unshift($opciones, ['valor' => $actual->valorDelPar(), 'etiqueta' => $actual->etiqueta().' (retirada)']);
        }

        return ['tarifas' => $opciones];
    }
}
