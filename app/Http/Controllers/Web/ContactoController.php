<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contacto\IndexContactoRequest;
use App\Http\Requests\Contacto\StoreContactoRequest;
use App\Http\Requests\Contacto\UpdateContactoRequest;
use App\Models\ContactoEmergencia;
use App\Models\Participante;
use App\Queries\ContactoQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Contactos de emergencia de un participante (`/participantes/{participante}/contactos`, RF-M2-04). Un participante
 * de otra organización, o un contacto que no es de ese participante, responden 404.
 */
class ContactoController extends Controller
{
    public function index(IndexContactoRequest $request, Participante $participante, ContactoQuery $consulta): View
    {
        $datos = ['participante' => $participante, 'contactos' => $consulta->paginar($participante, $request->filtros(), $request->porPagina())];

        // Petición AJAX del listado dinámico: solo la parcial. Sin JS, la página completa.
        return view($request->ajax() ? 'contactos._tabla' : 'contactos.index', $datos);
    }

    public function create(Participante $participante): View
    {
        Gate::authorize('create', ContactoEmergencia::class);

        return view('contactos.create', ['participante' => $participante, 'contacto' => new ContactoEmergencia]);
    }

    public function store(StoreContactoRequest $request, Participante $participante): RedirectResponse
    {
        $contacto = $participante->contactos()->create($request->validated());

        return $this->volver($participante, "Contacto «{$contacto->nombre_contacto}» agregado.");
    }

    public function edit(Participante $participante, ContactoEmergencia $contacto): View
    {
        Gate::authorize('update', $contacto);

        return view('contactos.edit', ['participante' => $participante, 'contacto' => $contacto]);
    }

    public function update(UpdateContactoRequest $request, Participante $participante, ContactoEmergencia $contacto): RedirectResponse
    {
        $contacto->update($request->validated());

        return $this->volver($participante, "Contacto «{$contacto->nombre_contacto}» actualizado.");
    }

    public function eliminar(Participante $participante, ContactoEmergencia $contacto): View
    {
        Gate::authorize('delete', $contacto);

        return view('contactos.eliminar', ['participante' => $participante, 'contacto' => $contacto]);
    }

    public function destroy(Participante $participante, ContactoEmergencia $contacto): RedirectResponse
    {
        Gate::authorize('delete', $contacto);
        $contacto->delete();

        return $this->volver($participante, "Contacto «{$contacto->nombre_contacto}» enviado a la papelera.");
    }

    public function papelera(IndexContactoRequest $request, Participante $participante, ContactoQuery $consulta): View
    {
        Gate::authorize('viewTrash', ContactoEmergencia::class);

        $datos = ['participante' => $participante, 'contactos' => $consulta->paginarPapelera($participante, $request->filtros(), $request->porPagina())];

        return view($request->ajax() ? 'contactos._tabla_papelera' : 'contactos.papelera', $datos);
    }

    public function restaurar(Participante $participante, ContactoEmergencia $contacto): RedirectResponse
    {
        Gate::authorize('restore', $contacto);

        if (! $contacto->trashed()) {
            return redirect()->route('participantes.contactos.index', $participante)->with('aviso', 'Ese contacto no estaba en la papelera.');
        }

        $contacto->restore();

        return $this->volver($participante, "Contacto «{$contacto->nombre_contacto}» restaurado.");
    }

    private function volver(Participante $participante, string $mensaje): RedirectResponse
    {
        return redirect()->route('participantes.contactos.index', $participante)->with('ok', $mensaje);
    }
}
