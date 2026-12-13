<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Miembro\IndexMiembroRequest;
use App\Http\Requests\Miembro\StoreMiembroRequest;
use App\Http\Requests\Miembro\UpdateMiembroRequest;
use App\Http\Resources\MiembroResource;
use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Queries\ComiteMiembroQuery;
use App\Services\ComiteMiembroService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * API del equipo de un comité. Reutiliza la consulta, el servicio y los Form Requests de la web.
 */
class ComiteMiembroController extends Controller
{
    public function index(IndexMiembroRequest $request, ComiteEvento $comite, ComiteMiembroQuery $consulta): AnonymousResourceCollection
    {
        return MiembroResource::collection($consulta->paginar($comite, $request->filtros(), $request->porPagina()));
    }

    public function papelera(IndexMiembroRequest $request, ComiteEvento $comite, ComiteMiembroQuery $consulta): AnonymousResourceCollection
    {
        Gate::authorize('viewTrash', ComiteMiembro::class);

        return MiembroResource::collection($consulta->paginarPapelera($comite, $request->filtros(), $request->porPagina()));
    }

    public function store(StoreMiembroRequest $request, ComiteEvento $comite, ComiteMiembroService $miembros): JsonResponse
    {
        $miembro = $miembros->agregar($comite, (int) $request->validated('id_participante'), (int) $request->validated('id_rol_comite'));

        return (new MiembroResource($miembro->load('rol')))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateMiembroRequest $request, ComiteMiembro $miembro, ComiteMiembroService $miembros): MiembroResource
    {
        return new MiembroResource($miembros->cambiarRol($miembro, (int) $request->validated('id_rol_comite'))->load(['participante', 'rol']));
    }

    public function destroy(ComiteMiembro $miembro, ComiteMiembroService $miembros): Response
    {
        Gate::authorize('delete', $miembro);

        $miembros->eliminar($miembro);

        return response()->noContent();
    }

    public function restaurar(ComiteMiembro $miembro, ComiteMiembroService $miembros): MiembroResource
    {
        Gate::authorize('restore', $miembro);

        abort_unless($miembro->trashed(), Response::HTTP_NOT_FOUND);

        return new MiembroResource($miembros->restaurar($miembro)->load(['participante', 'rol']));
    }
}
