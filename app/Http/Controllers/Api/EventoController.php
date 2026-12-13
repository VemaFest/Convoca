<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Evento\CambiarEstadoEventoRequest;
use App\Http\Requests\Evento\IndexEventoRequest;
use App\Http\Requests\Evento\StoreEventoRequest;
use App\Http\Requests\Evento\UpdateEventoRequest;
use App\Http\Resources\EventoResource;
use App\Models\Evento;
use App\Queries\EventoQuery;
use App\Services\EventoEstadoService;
use App\Services\EventoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

/**
 * API de eventos de la organización del token. Reutiliza la consulta, los servicios y los Form Requests de la
 * interfaz web. Va bajo `inquilino`: un Superadministrador no tiene organización en la API y recibe 409. Un
 * evento de otra organización responde 404.
 */
class EventoController extends Controller
{
    public function index(IndexEventoRequest $request, EventoQuery $consulta): AnonymousResourceCollection
    {
        return $this->coleccion($consulta->paginar($request->filtros(), $request->porPagina()));
    }

    public function duplicar(Evento $evento, EventoService $eventos): JsonResponse
    {
        Gate::authorize('duplicar', $evento);

        return (new EventoResource($eventos->duplicar($evento)->load(['tipoEvento', 'sede', 'estado'])))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function papelera(IndexEventoRequest $request, EventoQuery $consulta): AnonymousResourceCollection
    {
        Gate::authorize('viewTrash', Evento::class);

        return $this->coleccion($consulta->paginarPapelera($request->filtros(), $request->porPagina()));
    }

    public function show(Evento $evento): EventoResource
    {
        Gate::authorize('view', $evento);

        return new EventoResource($evento);
    }

    public function store(StoreEventoRequest $request, EventoService $eventos): JsonResponse
    {
        return (new EventoResource($eventos->crear($request->datos(), $request->file('logo'))))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateEventoRequest $request, Evento $evento, EventoService $eventos): EventoResource
    {
        return new EventoResource($eventos->actualizar($evento, $request->datos(), $request->file('logo'), $request->boolean('quitar_logo')));
    }

    public function estado(CambiarEstadoEventoRequest $request, Evento $evento, EventoEstadoService $estados): EventoResource
    {
        return new EventoResource($estados->cambiar($evento, $request->estado()));
    }

    public function destroy(Evento $evento, EventoService $eventos): Response
    {
        Gate::authorize('delete', $evento);

        $eventos->eliminar($evento);

        return response()->noContent();
    }

    /**
     * Restaura un evento de la papelera. Si no está en ella, 404: para la API «restaurar» solo existe
     * sobre lo que está borrado.
     */
    public function restaurar(Evento $evento, EventoService $eventos): EventoResource
    {
        Gate::authorize('restore', $evento);

        abort_unless($evento->trashed(), Response::HTTP_NOT_FOUND);

        return new EventoResource($eventos->restaurar($evento));
    }

    /**
     * La consulta del listado ya trae tipo y estado; la sede la usa solo la API.
     *
     * @param  LengthAwarePaginator<int, Evento>  $eventos
     */
    private function coleccion(LengthAwarePaginator $eventos): AnonymousResourceCollection
    {
        $eventos->getCollection()->load('sede');

        return EventoResource::collection($eventos);
    }
}
