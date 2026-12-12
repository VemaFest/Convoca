<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\TipoEvento;
use App\Models\User;

/**
 * Tipos de evento (matriz §8.4, «Sedes y tipos de evento»): el Administrador de organización los
 * gestiona; el Organizador los crea y edita, pero no los elimina (nota ¹ de la matriz); el resto de
 * roles no los toca. La papelera y restaurar son del Administrador («Auditoría y papelera»).
 *
 * El Superadministrador pasa por `Gate::before`, dentro de la organización en la que actúa. El
 * aislamiento entre organizaciones no es de esta policy: lo hace el Global Scope, que convierte
 * «el tipo de otra organización» en un 404 antes de que se consulte nada acá.
 */
class TipoEventoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([Rol::AdministradorOrganizacion->value, Rol::Organizador->value]);
    }

    public function view(User $user, TipoEvento $tipo): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, TipoEvento $tipo): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, TipoEvento $tipo): bool
    {
        return $user->hasRole(Rol::AdministradorOrganizacion->value);
    }

    public function viewTrash(User $user): bool
    {
        return $user->hasRole(Rol::AdministradorOrganizacion->value);
    }

    public function restore(User $user, TipoEvento $tipo): bool
    {
        return $user->hasRole(Rol::AdministradorOrganizacion->value);
    }
}
