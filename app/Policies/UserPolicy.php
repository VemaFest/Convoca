<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\User;

/**
 * Usuarios y roles (matriz §8.4): Superadministrador (que ya pasa por
 * `Gate::before`) y Administrador de organización. El administrador gestiona solo
 * a los usuarios de su organización y nunca a un Superadministrador.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Rol::AdministradorOrganizacion->value);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Rol::AdministradorOrganizacion->value);
    }

    public function view(User $user, User $objetivo): bool
    {
        return $this->gestiona($user, $objetivo);
    }

    public function update(User $user, User $objetivo): bool
    {
        return $this->gestiona($user, $objetivo);
    }

    /**
     * `users` no tiene borrado suave ni papelera (CLAUDE.md §3.4): a un usuario se le da de baja quitándole
     * el rol. Estos tres métodos existen para completar el conjunto de toda policy y dicen que no a todos.
     * Ojo: `Gate::before` concede todo al Superadministrador, así que el «no» vale para el resto de roles;
     * lo que impide eliminar de verdad es que no existe ninguna ruta de eliminar ni de papelera.
     */
    public function delete(User $user, User $objetivo): bool
    {
        return false;
    }

    public function viewTrash(User $user): bool
    {
        return false;
    }

    public function restore(User $user, User $objetivo): bool
    {
        return false;
    }

    /**
     * Restablecer la contraseña de otro usuario (RF-MT-14).
     */
    public function restablecerPassword(User $user, User $objetivo): bool
    {
        return $this->gestiona($user, $objetivo);
    }

    private function gestiona(User $user, User $objetivo): bool
    {
        return $user->hasRole(Rol::AdministradorOrganizacion->value)
            && $objetivo->id_organizacion !== null
            && $objetivo->id_organizacion === $user->id_organizacion;
    }
}
