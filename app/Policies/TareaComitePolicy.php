<?php

namespace App\Policies;

use App\Enums\Rol;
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

    /** «Mis tareas» (RF-M5-08). */
    public function viewOwn(User $user): bool
    {
        return $user->hasRole(Rol::Participante->value);
    }

    /** Quien gestiona el comité, o el responsable de la tarea (matriz §8.4, nota 4: solo el estado). */
    public function cambiarEstado(User $user, TareaComite $tarea): bool
    {
        return $this->update($user, $tarea) || $this->esPropia($user, $tarea);
    }

    private function esPropia(User $user, TareaComite $tarea): bool
    {
        return $this->viewOwn($user)
            && $user->id_participante !== null
            && (int) $tarea->responsable?->id_participante === (int) $user->id_participante;
    }
}
