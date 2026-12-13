<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contacto\IndexContactoRequest;
use App\Http\Requests\Contacto\StoreContactoRequest;
use App\Http\Requests\Contacto\UpdateContactoRequest;
use App\Http\Resources\ContactoResource;
use App\Models\ContactoEmergencia;
use App\Models\Participante;
use App\Queries\ContactoQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * API de contactos de emergencia. Se listan y crean a través del participante; los demás verbos van directo a
 * `/contactos/{contacto}` (ERS, módulo 2), donde el aislamiento lo da `DelParticipanteScope`.
 */
class ContactoController extends Controller
{
    public function index(IndexContactoRequest $request, Participante $participante, ContactoQuery $consulta): AnonymousResourceCollection
    {
        return ContactoResource::collection($consulta->paginar($participante, $request->filtros(), $request->porPagina()));
    }

    public function papelera(IndexContactoRequest $request, Participante $participante, ContactoQuery $consulta): AnonymousResourceCollection
    {
        Gate::authorize('viewTrash', ContactoEmergencia::class);

        return ContactoResource::collection($consulta->paginarPapelera($participante, $request->filtros(), $request->porPagina()));
    }

    public function store(StoreContactoRequest $request, Participante $participante): JsonResponse
    {
        $contacto = $participante->contactos()->create($request->validated());

        return (new ContactoResource($contacto))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(ContactoEmergencia $contacto): ContactoResource
    {
        Gate::authorize('view', $contacto);

        return new ContactoResource($contacto);
    }

    public function update(UpdateContactoRequest $request, ContactoEmergencia $contacto): ContactoResource
    {
        $contacto->update($request->validated());

        return new ContactoResource($contacto);
    }

    public function destroy(ContactoEmergencia $contacto): Response
    {
        Gate::authorize('delete', $contacto);
        $contacto->delete();

        return response()->noContent();
    }

    public function restaurar(ContactoEmergencia $contacto): ContactoResource
    {
        Gate::authorize('restore', $contacto);
        abort_unless($contacto->trashed(), Response::HTTP_NOT_FOUND);
        $contacto->restore();

        return new ContactoResource($contacto);
    }
}
