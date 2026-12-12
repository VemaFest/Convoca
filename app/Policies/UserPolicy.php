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
