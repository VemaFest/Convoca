<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usuario\IndexUsuarioRequest;
use App\Http\Requests\Usuario\RestablecerPasswordRequest;
use App\Http\Requests\Usuario\StoreUsuarioRequest;
use App\Http\Requests\Usuario\UpdateUsuarioRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Queries\UserQuery;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * API de usuarios de la organización en la que se actúa. Reutiliza la consulta, el
 * servicio y los Form Requests de la web.
 *
 * El inquilino sale del usuario del token, nunca de la petición. Un Superadministrador
 * no tiene organización en la API (no hay sesión desde la que «actuar como»): recibe
 * 409 y administra los usuarios de una organización desde la interfaz web.
 *
 * No hay DELETE ni papelera: `users` no tiene borrado suave (CLAUDE.md §3.4); a un
 * usuario se le da de baja quitándole el rol.
 */
class UsuarioController extends Controller
{
    public function index(IndexUsuarioRequest $request, UserQuery $consulta): AnonymousResourceCollection
    {
        return UserResource::collection($consulta->paginar($request->filtros(), $request->porPagina()));
    }

    public function show(User $usuario): UserResource
    {
        Gate::authorize('view', $usuario);

        return new UserResource($usuario->load('roles'));
    }

    public function store(StoreUsuarioRequest $request, UserService $usuarios): JsonResponse
    {
        $usuario = $usuarios->crear($request->safe()->only(['name', 'username', 'password', 'id_participante']), $request->validated('roles'));

        return (new UserResource($usuario->load('roles')))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateUsuarioRequest $request, User $usuario, UserService $usuarios): UserResource
    {
        $usuario = $usuarios->actualizar($usuario, $request->safe()->only(['name', 'id_participante']), $request->validated('roles'));

        return new UserResource($usuario->load('roles'));
    }

    /**
     * Restablece la contraseña de otro usuario de la organización (RF-MT-14).
     */
    public function restablecer(RestablecerPasswordRequest $request, User $usuario, UserService $usuarios): Response
    {
        $usuarios->restablecerPassword($usuario, $request->validated('password'));

        return response()->noContent();
    }
}
