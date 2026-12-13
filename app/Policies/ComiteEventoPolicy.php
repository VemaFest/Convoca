<?php

namespace App\Policies;

use App\Models\ComiteEvento;
use App\Models\Evento;
use App\Models\User;

/**
 * Comités y tareas (matriz §8.4): puede con ellos quien puede con los eventos; la papelera es del Administrador.
 * El aislamiento no es de esta policy: lo hace `DelEventoScope` (404 antes de llegar acá).
 */
class ComiteEventoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('viewAny', Evento::class);
    }

    public function view(User $user, ComiteEvento $comite): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ComiteEvento $comite): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, ComiteEvento $comite): bool
    {
        return $this->viewAny($user);
    }

    public function viewTrash(User $user): bool
    {
        return $user->can('viewTrash', Evento::class);
    }

    public function restore(User $user, ComiteEvento $comite): bool
    {
        return $this->viewTrash($user);
    }
}
