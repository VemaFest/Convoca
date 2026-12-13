<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Miembro\IndexMiembroRequest;
use App\Http\Requests\Miembro\StoreMiembroRequest;
use App\Http\Requests\Miembro\UpdateMiembroRequest;
use App\Http\Requests\Participante\IndexParticipanteRequest;
use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\RolComite;
use App\Models\Sexo;
use App\Queries\ComiteMiembroQuery;
use App\Queries\ParticipanteQuery;
use App\Services\ComiteMiembroService;
use App\Services\ComiteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * El equipo de un comité (RF-M5-02). El listado vive en la pantalla del comité (`comites.show`); acá se suman
 * personas y se cambia su rol. Lo de otra organización responde 404.
 */
class ComiteMiembroController extends Controller
{
    public function create(IndexParticipanteRequest $request, ComiteEvento $comite, ParticipanteQuery $consulta, ComiteService $comites): View
    {
        Gate::authorize('create', ComiteMiembro::class);
        $comites->exigirEditable($comite->evento);

        $datos = [
            'comite' => $comite,
            'participantes' => $consulta->paginarSinComite($comite, $request->filtros(), $request->porPagina()),
            'roles' => $this->roles(),
        ];

        // Petición AJAX del listado dinámico: solo la parcial.
        return $request->ajax()
            ? view('miembros._candidatos', $datos)
            : view('miembros.create', $datos + ['sexos' => Sexo::orderBy('id_sexo')->pluck('nombre_sexo', 'id_sexo')]);
    }

    public function store(StoreMiembroRequest $request, ComiteEvento $comite, ComiteMiembroService $miembros): RedirectResponse
    {
        $miembro = $miembros->agregar($comite, (int) $request->validated('id_participante'), (int) $request->validated('id_rol_comite'));

        return redirect()->route('comites.miembros.create', $comite)->with('ok', "{$miembro->participante->nombreCompleto()} quedó en el comité.");
    }

    public function edit(ComiteMiembro $miembro, ComiteService $comites): View
    {
        Gate::authorize('update', $miembro);
        $comites->exigirEditable($miembro->comite->evento);

        return view('miembros.edit', ['miembro' => $miembro, 'comite' => $miembro->comite, 'roles' => $this->roles()]);
    }

    public function update(UpdateMiembroRequest $request, ComiteMiembro $miembro, ComiteMiembroService $miembros): RedirectResponse
    {
        $miembros->cambiarRol($miembro, (int) $request->validated('id_rol_comite'));

        return redirect()->route('comites.show', $miembro->id_comite)->with('ok', "Rol de {$miembro->participante->nombreCompleto()} actualizado.");
    }

    public function eliminar(ComiteMiembro $miembro, ComiteService $comites): View
    {
        Gate::authorize('delete', $miembro);
        $comites->exigirEditable($miembro->comite->evento);

        return view('miembros.eliminar', ['miembro' => $miembro, 'comite' => $miembro->comite]);
    }

    public function destroy(ComiteMiembro $miembro, ComiteMiembroService $miembros): RedirectResponse
    {
        Gate::authorize('delete', $miembro);
        $miembros->eliminar($miembro);

        return redirect()->route('comites.show', $miembro->id_comite)->with('ok', "{$miembro->participante->nombreCompleto()} salió del comité.");
    }

    public function papelera(IndexMiembroRequest $request, ComiteEvento $comite, ComiteMiembroQuery $consulta): View
    {
        Gate::authorize('viewTrash', ComiteMiembro::class);

        $datos = ['comite' => $comite, 'miembros' => $consulta->paginarPapelera($comite, $request->filtros(), $request->porPagina())];

        return $request->ajax()
            ? view('miembros._tabla_papelera', $datos)
            : view('miembros.papelera', $datos + ['roles' => $this->roles()]);
    }

    public function restaurar(ComiteMiembro $miembro, ComiteMiembroService $miembros): RedirectResponse
    {
        Gate::authorize('restore', $miembro);
        $respuesta = redirect()->route('comites.show', $miembro->id_comite);

        if (! $miembro->trashed()) {
            return $respuesta->with('aviso', 'Esa persona no estaba en la papelera.');
        }

        $miembros->restaurar($miembro);

        return $respuesta->with('ok', "{$miembro->participante->nombreCompleto()} volvió al comité.");
    }

    /**
     * @return array<int, string>
     */
    private function roles(): array
    {
        return RolComite::orderBy('id_rol_comite')->pluck('nombre_rol_comite', 'id_rol_comite')->all();
    }
}
