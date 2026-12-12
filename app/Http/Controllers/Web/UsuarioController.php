<?php

namespace App\Http\Controllers\Web;

use App\Enums\Rol;
use App\Http\Controllers\Controller;
use App\Http\Requests\Usuario\IndexUsuarioRequest;
use App\Http\Requests\Usuario\RestablecerPasswordRequest;
use App\Http\Requests\Usuario\StoreUsuarioRequest;
use App\Http\Requests\Usuario\UpdateUsuarioRequest;
use App\Models\User;
use App\Queries\UserQuery;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Usuarios de la organización en la que se actúa. No hay eliminar ni papelera:
 * `users` no tiene borrado suave (CLAUDE.md §3.4).
 */
class UsuarioController extends Controller
{
    public function index(IndexUsuarioRequest $request, UserQuery $consulta): View
    {
        $usuarios = $consulta->paginar($request->filtros(), $request->porPagina());

        // Petición AJAX del listado dinámico: solo la parcial. Sin JS, la página completa.
        if ($request->ajax()) {
            return view('usuarios._tabla', ['usuarios' => $usuarios]);
        }

        return view('usuarios.index', ['usuarios' => $usuarios, 'roles' => Rol::deOrganizacion()]);
    }

    public function create(UserService $usuarios): View
    {
        Gate::authorize('create', User::class);

        return view('usuarios.create', ['usuario' => new User, 'rolesAsignables' => $usuarios->rolesAsignables(), 'rolesDelUsuario' => []]);
    }

    public function store(StoreUsuarioRequest $request, UserService $usuarios): RedirectResponse
    {
        $usuario = $usuarios->crear($request->safe()->only(['name', 'username', 'password']), $request->validated('roles'));

        return redirect()->route('usuarios.index')->with('ok', "Usuario «{$usuario->name}» creado.");
    }

    public function edit(User $usuario, UserService $usuarios): View
    {
        Gate::authorize('update', $usuario);

        return view('usuarios.edit', [
            'usuario' => $usuario,
            'rolesAsignables' => $usuarios->rolesAsignables(),
            'rolesDelUsuario' => $usuario->getRoleNames()->all(),
        ]);
    }

    public function update(UpdateUsuarioRequest $request, User $usuario, UserService $usuarios): RedirectResponse
    {
        $usuarios->actualizar($usuario, $request->safe()->only(['name']), $request->validated('roles'));

        return redirect()->route('usuarios.index')->with('ok', "Usuario «{$usuario->name}» actualizado.");
    }

    public function password(User $usuario): View
    {
        Gate::authorize('restablecerPassword', $usuario);

        return view('usuarios.password', ['usuario' => $usuario]);
    }

    public function restablecer(RestablecerPasswordRequest $request, User $usuario, UserService $usuarios): RedirectResponse
    {
        $usuarios->restablecerPassword($usuario, $request->validated('password'));

        return redirect()->route('usuarios.index')
            ->with('ok', "Contraseña de «{$usuario->name}» restablecida. Sus sesiones abiertas se cerraron.");
    }
}
