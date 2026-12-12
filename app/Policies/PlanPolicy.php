<?php

namespace App\Policies;

use App\Models\Plan;
use App\Models\User;

/**
 * Los planes son un catálogo global: solo los administra el Superadministrador
 * (RF-M0-01). No hay Global Scope ni distinción por organización.
 */
class PlanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esSuperadministrador();
    }

    public function view(User $user, Plan $plan): bool
    {
        return $user->esSuperadministrador();
    }

    public function create(User $user): bool
    {
        return $user->esSuperadministrador();
    }

    public function update(User $user, Plan $plan): bool
    {
        return $user->esSuperadministrador();
    }

    public function delete(User $user, Plan $plan): bool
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

    public function restore(User $user, Plan $plan): bool
    {
        return $user->esSuperadministrador();
    }
}
