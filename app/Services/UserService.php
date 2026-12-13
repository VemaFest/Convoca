<?php

namespace App\Services;

use App\Enums\Rol;
use App\Exceptions\ReglaDeNegocio;
use App\Models\User;
use App\Support\Inquilino;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Altas, cambios de rol y restablecimiento de contraseña de los usuarios de una
 * organización. `users` no se elimina ni tiene papelera (CLAUDE.md §3.4): a un
 * usuario se le da de baja quitándole el rol.
 *
 * Reglas, todas con el actor de `Auth::user()` y el inquilino de `Inquilino::id()`,
 * nunca de la petición:
 *
 * - `id_organizacion` la fija este servicio desde el inquilino. No es asignable en
 *   masa: NULL es el Superadministrador (RN-11).
 * - El rol se otorga dentro de la organización del usuario destino, con
 *   `Inquilino::como()`, no en el contexto de quien lo otorga.
 * - Nadie otorga un rol por encima del suyo, y el rol Superadministrador no se
 *   otorga a un usuario de organización (RN-11).
 * - Ninguna organización se queda sin Administrador de organización (RN-26).
 * - Solo se gestionan usuarios de la organización en la que se actúa; nunca un
 *   Superadministrador.
 */
class UserService
{
    /**
     * @param  array{name: string, username: string, password: string}  $datos
     * @param  array<int, string>  $roles  Nombres de rol (valores de `Rol`).
     */
    public function crear(array $datos, array $roles): User
    {
        $organizacion = Inquilino::id() ?? throw new ReglaDeNegocio('Entrá primero a una organización para crear usuarios.');

        $this->validarRoles($roles);

        return DB::transaction(function () use ($datos, $roles, $organizacion): User {
            $usuario = new User(['name' => $datos['name'], 'username' => $datos['username'], 'password' => $datos['password']]);
            $usuario->id_organizacion = $organizacion;
            $usuario->id_participante = $datos['id_participante'] ?? null;
            $usuario->save();

            $this->asignarRoles($usuario, $roles);

            return $usuario;
        });
    }

    /**
     * @param  array{name: string}  $datos
     * @param  array<int, string>  $roles  Los roles que quedarán, completos: lo que falte se quita.
     */
    public function actualizar(User $usuario, array $datos, array $roles): User
    {
        $this->asegurarGestionable($usuario);
        $this->validarRoles($roles);

        return DB::transaction(function () use ($usuario, $datos, $roles): User {
            $this->bloquearOrganizacion($usuario);

            $actuales = $this->nombresDeRol($usuario);
            $this->validarQuitaDeAdministrador($usuario, $actuales, $roles);

            $usuario->fill(['name' => $datos['name']]);

            // Sin la clave (una petición de la API que no lo menciona) el vínculo queda como estaba; vacía lo quita.
            if (array_key_exists('id_participante', $datos)) {
                $usuario->id_participante = $datos['id_participante'];
            }

            $usuario->save();
            $this->asignarRoles($usuario, $roles);

            return $usuario;
        });
    }

    /**
     * Restablece la contraseña (RF-MT-14). Cierra las sesiones y revoca los tokens
     * de la API de ese usuario: quien tenía la contraseña vieja no sigue dentro.
     */
    public function restablecerPassword(User $usuario, string $password): void
    {
        $this->asegurarGestionable($usuario);

        DB::transaction(function () use ($usuario, $password): void {
            $usuario->password = $password;
            $usuario->password_changed_at = null; // RN-33: la puso otra persona, tiene que cambiarla al entrar.
            $usuario->save();

            $usuario->tokens()->delete();
            DB::table('sessions')->where('user_id', $usuario->id)->delete();
        });
    }

    /**
     * Solo se gestiona a un usuario de la organización en la que se actúa. Nunca
     * a un Superadministrador (`id_organizacion` nulo), ni siquiera siendo uno.
     *
     * @throws AuthorizationException
     */
    private function asegurarGestionable(User $usuario): void
    {
        $inquilino = Inquilino::id();

        if ($usuario->id_organizacion === null || $inquilino === null || (int) $usuario->id_organizacion !== $inquilino) {
            throw new AuthorizationException('Ese usuario no se puede gestionar desde esta organización.');
        }
    }

    /**
     * @param  array<int, string>  $roles
     */
    private function validarRoles(array $roles): void
    {
        $actor = Auth::user();
        $nivelDelActor = $this->nivelDe($actor);

        foreach ($roles as $nombre) {
            $rol = Rol::tryFrom($nombre) ?? throw new ReglaDeNegocio("«{$nombre}» no es un rol del sistema.");

            if ($rol === Rol::Superadministrador) {
                throw new ReglaDeNegocio('El rol Superadministrador no se otorga a un usuario de una organización: es el de quien no pertenece a ninguna.');
            }

            if ($rol->nivel() > $nivelDelActor) {
                throw new ReglaDeNegocio("No podés otorgar el rol «{$rol->value}»: está por encima del tuyo.");
            }
        }
    }

    /**
     * RN-26: no se le quita el rol al último Administrador de la organización, ni
     * se quita uno su propio rol de administrador.
     *
     * @param  array<int, string>  $actuales
     * @param  array<int, string>  $nuevos
     */
    private function validarQuitaDeAdministrador(User $usuario, array $actuales, array $nuevos): void
    {
        $eraAdministrador = $this->tieneRolAdministrativo($actuales);

        if (! $eraAdministrador || $this->tieneRolAdministrativo($nuevos)) {
            return;
        }

        if (Auth::id() === $usuario->id) {
            throw new ReglaDeNegocio('No podés quitarte tu propio rol de Administrador de organización. Pedile a otro administrador que lo haga.');
        }

        $cuantos = $this->contarAdministradores($usuario);

        if ($cuantos <= 1) {
            throw new ReglaDeNegocio("«{$usuario->organizacion->nombre_organizacion}» tiene {$cuantos} Administrador de organización y es «{$usuario->name}». Asigná ese rol a otra persona antes de quitárselo.");
        }
    }

    /**
     * @param  array<int, string>  $nombres
     */
    private function tieneRolAdministrativo(array $nombres): bool
    {
        foreach ($nombres as $nombre) {
            if (Rol::tryFrom($nombre)?->esAdministrativo()) {
                return true;
            }
        }

        return false;
    }

    private function contarAdministradores(User $usuario): int
    {
        return Inquilino::como((int) $usuario->id_organizacion, fn () => User::where('id_organizacion', $usuario->id_organizacion)
            ->role(Rol::AdministradorOrganizacion->value)
            ->count());
    }

    /**
     * Serializa los cambios de roles de una misma organización: dos peticiones que
     * quitan el rol a dos administradores a la vez no pueden dejarla sin ninguno.
     */
    private function bloquearOrganizacion(User $usuario): void
    {
        User::where('id_organizacion', $usuario->id_organizacion)->lockForUpdate()->pluck('id');
    }

    /**
     * Los roles se otorgan en la organización del usuario destino, no en el
     * contexto de quien los otorga.
     *
     * @param  array<int, string>  $roles
     */
    private function asignarRoles(User $usuario, array $roles): void
    {
        Inquilino::como((int) $usuario->id_organizacion, function () use ($usuario, $roles): void {
            $usuario->syncRoles($roles);
        });
    }

    /**
     * @return array<int, string>
     */
    private function nombresDeRol(User $usuario): array
    {
        return Inquilino::como((int) $usuario->id_organizacion, fn () => $usuario->unsetRelation('roles')->getRoleNames()->all());
    }

    /**
     * El nivel del actor: el Superadministrador, el más alto; los demás, el de su
     * rol más alto dentro de su organización.
     */
    private function nivelDe(?User $actor): int
    {
        if ($actor === null) {
            return 0;
        }

        if ($actor->esSuperadministrador()) {
            return Rol::Superadministrador->nivel();
        }

        $niveles = Inquilino::como((int) $actor->id_organizacion, fn () => collect($actor->unsetRelation('roles')->getRoleNames())
            ->map(fn (string $nombre) => Rol::tryFrom($nombre)?->nivel() ?? 0));

        return (int) $niveles->max();
    }

    /**
     * Los roles que el actor puede ofrecer en un formulario.
     *
     * @return array<int, Rol>
     */
    public function rolesAsignables(): array
    {
        $nivel = $this->nivelDe(Auth::user());

        return array_values(array_filter(Rol::deOrganizacion(), fn (Rol $rol) => $rol->nivel() <= $nivel));
    }
}
