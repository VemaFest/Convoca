<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tarea\CambiarEstadoTareaRequest;
use App\Http\Requests\Tarea\IndexMisTareasRequest;
use App\Http\Requests\Tarea\IndexTareaRequest;
use App\Http\Requests\Tarea\StoreTareaRequest;
use App\Http\Requests\Tarea\UpdateTareaRequest;
use App\Http\Resources\TareaResource;
use App\Models\ComiteEvento;
use App\Models\TareaComite;
use App\Queries\TareaQuery;
use App\Services\TareaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * API de las tareas. Reutiliza la consulta, el servicio y los Form Requests de la web.
 */
class TareaComiteController extends Controller
{
    private const RELACIONES = ['comite', 'estado', 'responsable.participante'];

    public function index(IndexTareaRequest $request, ComiteEvento $comite, TareaQuery $consulta): AnonymousResourceCollection
    {
        return TareaResource::collection($consulta->paginar($comite, $request->filtros(), $request->porPagina()));
    }

    public function papelera(IndexTareaRequest $request, ComiteEvento $comite, TareaQuery $consulta): AnonymousResourceCollection
    {
        Gate::authorize('viewTrash', TareaComite::class);

        return TareaResource::collection($consulta->paginarPapelera($comite, $request->filtros(), $request->porPagina()));
    }

    /** Las tareas a cargo de quien pregunta (RF-M5-08). */
    public function mias(IndexMisTareasRequest $request, TareaQuery $consulta): AnonymousResourceCollection
    {
        return TareaResource::collection($consulta->paginarDe($request->user()->id_participante, $request->filtros(), $request->porPagina()));
    }

    public function show(TareaComite $tarea): TareaResource
    {
        Gate::authorize('view', $tarea);

        return new TareaResource($tarea->load(self::RELACIONES));
    }

    public function store(StoreTareaRequest $request, ComiteEvento $comite, TareaService $tareas): JsonResponse
    {
        $tarea = $tareas->crear($comite, $request->datos(), $request->idMiembro());

        return (new TareaResource($tarea->load(self::RELACIONES)))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateTareaRequest $request, TareaComite $tarea, TareaService $tareas): TareaResource
    {
        return new TareaResource($tareas->actualizar($tarea, $request->datos(), $request->idMiembro())->load(self::RELACIONES));
    }

    public function estado(CambiarEstadoTareaRequest $request, TareaComite $tarea, TareaService $tareas): TareaResource
    {
        $tarea = $tareas->cambiarEstado($tarea, (int) $request->validated('id_estado_tarea'), $request->soloResponsable());

        return new TareaResource($tarea->load(self::RELACIONES));
    }

    public function destroy(TareaComite $tarea, TareaService $tareas): Response
    {
        Gate::authorize('delete', $tarea);

        $tareas->eliminar($tarea);

        return response()->noContent();
    }

    public function restaurar(TareaComite $tarea, TareaService $tareas): TareaResource
    {
        Gate::authorize('restore', $tarea);

        abort_unless($tarea->trashed(), Response::HTTP_NOT_FOUND);

        return new TareaResource($tareas->restaurar($tarea)->load(self::RELACIONES));
    }
}
