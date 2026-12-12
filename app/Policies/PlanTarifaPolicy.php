<?php

namespace App\Policies;

use App\Models\PlanTarifa;
use App\Models\User;

/**
 * Las tarifas son un catálogo global, como los planes: solo las administra el
 * Superadministrador (RF-M0-02). No hay Global Scope ni distinción por organización.
 */
class PlanTarifaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esSuperadministrador();
    }

    public function view(User $user, PlanTarifa $tarifa): bool
    {
        return $user->esSuperadministrador();
    }

    public function create(User $user): bool
    {
        return $user->esSuperadministrador();
    }

    public function update(User $user, PlanTarifa $tarifa): bool
    {
        return $user->esSuperadministrador();
    }

    public function delete(User $user, PlanTarifa $tarifa): bool
    {
        return $user->esSuperadministrador();
    }

    /**
     * Ver la papelera de este recurso (listado de lo eliminado).
     */
    public function viewTrash(User $user): bool
    {
        return $user->esSuperadministrador();
    }

    public function restore(User $user, PlanTarifa $tarifa): bool
    {
        return $user->esSuperadministrador();
    }
}
