<?php

namespace App\Policies;

use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\User;

/**
 * El equipo es parte del comité (matriz §8.4, «Comités y tareas»): puede con él quien puede con los comités. El
 * aislamiento lo hace `DelComiteScope` (404 antes de llegar acá).
 */
class ComiteMiembroPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('viewAny', ComiteEvento::class);
    }

    public function view(User $user, ComiteMiembro $miembro): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ComiteMiembro $miembro): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, ComiteMiembro $miembro): bool
    {
        return $this->viewAny($user);
    }

    public function viewTrash(User $user): bool
    {
        return $user->can('viewTrash', ComiteEvento::class);
    }

    public function restore(User $user, ComiteMiembro $miembro): bool
    {
        return $this->viewTrash($user);
    }
}
