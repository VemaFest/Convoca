<?php

namespace App\Policies;

use App\Models\ContactoEmergencia;
use App\Models\Participante;
use App\Models\User;

/**
 * Matriz §8.4 y RNF-32: los contactos de emergencia los ven y gestionan el Administrador y el Organizador; Registro
 * de entrada no. La papelera y restaurar son del Administrador. El aislamiento no es de esta policy: lo hace
 * `DelParticipanteScope` (404 antes de llegar acá).
 */
class ContactoEmergenciaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('create', Participante::class);
    }

    public function view(User $user, ContactoEmergencia $contacto): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ContactoEmergencia $contacto): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, ContactoEmergencia $contacto): bool
    {
        return $this->viewAny($user);
    }

    public function viewTrash(User $user): bool
    {
        return $user->can('viewTrash', Participante::class);
    }

    public function restore(User $user, ContactoEmergencia $contacto): bool
    {
        return $this->viewTrash($user);
    }
}
