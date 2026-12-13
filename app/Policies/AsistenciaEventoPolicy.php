<?php

namespace App\Policies;

use App\Models\AsistenciaEvento;
use App\Models\Participante;
use App\Models\User;

/**
 * Matriz §8.4: registran y consultan la entrada el Administrador, el Organizador y Registro de entrada; anularla
 * (RF-M4-08) es del Administrador y el Organizador. No hay papelera: una entrada anulada se restaura registrando de
 * nuevo al participante (RN-13). El aislamiento no es de esta policy: lo hace `DeLaInscripcionScope`.
 */
class AsistenciaEventoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('viewAny', Participante::class);
    }

    public function view(User $user, AsistenciaEvento $asistencia): bool
    {
        return $this->viewAny($user);
    }

    /** Registrar la entrada. */
    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /** Una entrada no se edita: se anula. */
    public function update(User $user, AsistenciaEvento $asistencia): bool
    {
        return false;
    }

    /** Anular. */
    public function delete(User $user, AsistenciaEvento $asistencia): bool
    {
        return $user->can('create', Participante::class);
    }

    public function viewTrash(User $user): bool
    {
        return false;
    }

    public function restore(User $user, AsistenciaEvento $asistencia): bool
    {
        return $this->create($user);
    }
}
