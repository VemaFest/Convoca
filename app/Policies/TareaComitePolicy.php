<?php

namespace App\Policies;

use App\Models\ComiteEvento;
use App\Models\TareaComite;
use App\Models\User;

/**
 * Las tareas son parte del comité (matriz §8.4, «Comités y tareas»): las gestiona quien gestiona los comités. El
 * aislamiento lo hace `DelComiteScope` (404 antes de llegar acá).
 */
class TareaComitePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('viewAny', ComiteEvento::class);
    }

    public function view(User $user, TareaComite $tarea): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, TareaComite $tarea): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, TareaComite $tarea): bool
    {
        return $this->viewAny($user);
    }

    public function viewTrash(User $user): bool
    {
        return $user->can('viewTrash', ComiteEvento::class);
    }

    public function restore(User $user, TareaComite $tarea): bool
    {
        return $this->viewTrash($user);
    }
}
