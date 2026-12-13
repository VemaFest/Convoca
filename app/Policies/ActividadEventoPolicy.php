<?php

namespace App\Policies;

use App\Models\ActividadEvento;
use App\Models\Evento;
use App\Models\User;

/**
 * La agenda es parte del evento (matriz §8.4, «Eventos y agenda»): puede con ella quien puede con los eventos.
 * El aislamiento no es de esta policy: lo hace `DelEventoScope` (404 antes de llegar acá).
 */
class ActividadEventoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('viewAny', Evento::class);
    }

    public function view(User $user, ActividadEvento $actividad): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ActividadEvento $actividad): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, ActividadEvento $actividad): bool
    {
        return $this->viewAny($user);
    }

    public function viewTrash(User $user): bool
    {
        return $user->can('viewTrash', Evento::class);
    }

    public function restore(User $user, ActividadEvento $actividad): bool
    {
        return $this->viewTrash($user);
    }
}
