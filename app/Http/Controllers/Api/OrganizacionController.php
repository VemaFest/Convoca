<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organizacion\CambiarEstadoOrganizacionRequest;
use App\Http\Requests\Organizacion\IndexOrganizacionRequest;
use App\Http\Requests\Organizacion\StoreOrganizacionRequest;
use App\Http\Requests\Organizacion\UpdateOrganizacionRequest;
use App\Http\Resources\OrganizacionResource;
use App\Models\Organizacion;
use App\Queries\OrganizacionQuery;
use App\Services\OrganizacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * API de organizaciones. Reutiliza las consultas, los servicios y los Form
 * Requests de la interfaz web: las reglas no se duplican entre SSR y API.
 *
 * El logo se sube como multipart/form-data. PHP no lee el cuerpo multipart de un
 * PUT, así que para actualizar con logo se envía POST con `_method=PUT`.
 */
class OrganizacionController extends Controller
{
    public function index(IndexOrganizacionRequest $request, OrganizacionQuery $consulta): AnonymousResourceCollection
    {
        return OrganizacionResource::collection($consulta->paginar($request->filtros(), $request->porPagina()));
    }

    public function papelera(IndexOrganizacionRequest $request, OrganizacionQuery $consulta): AnonymousResourceCollection
    {
        Gate::authorize('viewTrash', Organizacion::class);

        return OrganizacionResource::collection($consulta->paginarPapelera($request->filtros(), $request->porPagina()));
    }

    public function show(Organizacion $organizacion): OrganizacionResource
    {
        Gate::authorize('view', $organizacion);

        return new OrganizacionResource($organizacion->load(['plan', 'modalidad']));
    }

    /**
     * El 201 trae, además de la organización, las `credenciales` de su primer administrador (RN-32): es la única
     * respuesta que las da. Van en un bloque propio, fuera de todo recurso, para que no puedan aparecer en un listado.
     */
    public function store(StoreOrganizacionRequest $request, OrganizacionService $organizaciones): JsonResponse
    {
        $creada = $organizaciones->crear($request->validated());

        return (new OrganizacionResource($creada->organizacion->load(['plan', 'modalidad'])))
            ->additional(['credenciales' => ['username' => $creada->usuario, 'password' => $creada->password]])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED)
            ->header('Cache-Control', 'no-store');
    }

    public function update(UpdateOrganizacionRequest $request, Organizacion $organizacion, OrganizacionService $organizaciones): OrganizacionResource
    {
        return new OrganizacionResource($organizaciones->actualizar($organizacion, $request->validated())->load(['plan', 'modalidad']));
    }

    public function estado(CambiarEstadoOrganizacionRequest $request, Organizacion $organizacion, OrganizacionService $organizaciones): OrganizacionResource
    {
        $organizaciones->cambiarEstado($organizacion, $request->boolean('activa'));

        return new OrganizacionResource($organizacion->load(['plan', 'modalidad']));
    }

    public function destroy(Organizacion $organizacion, OrganizacionService $organizaciones): Response
    {
        Gate::authorize('delete', $organizacion);

        $organizaciones->eliminar($organizacion);

        return response()->noContent();
    }

    /**
     * Restaura una organización de la papelera. Si no está en ella, 404.
     */
    public function restaurar(Organizacion $organizacion, OrganizacionService $organizaciones): OrganizacionResource
    {
        Gate::authorize('restore', $organizacion);

        abort_unless($organizacion->trashed(), Response::HTTP_NOT_FOUND);

        return new OrganizacionResource($organizaciones->restaurar($organizacion)->load(['plan', 'modalidad']));
    }
}
