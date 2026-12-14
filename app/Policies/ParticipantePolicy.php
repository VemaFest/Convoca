<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Participante;
use App\Models\User;

/**
 * Participantes (matriz §8.4): los gestionan el Administrador de organización y el Organizador; Registro de entrada
 * solo los busca, así que entra al listado pero no al detalle. Eliminar, la papelera y restaurar son del Administrador.
 */
class ParticipantePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([Rol::AdministradorOrganizacion->value, Rol::Organizador->value, Rol::RegistroEntrada->value]);
    }

    public function view(User $user, Participante $participante): bool
    {
        return $this->create($user);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([Rol::AdministradorOrganizacion->value, Rol::Organizador->value]);
    }

    public function update(User $user, Participante $participante): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Participante $participante): bool
    {
        return $user->hasRole(Rol::AdministradorOrganizacion->value);
    }

    public function viewTrash(User $user): bool
    {
        return $user->hasRole(Rol::AdministradorOrganizacion->value);
    }

    public function restore(User $user, Participante $participante): bool
    {
        return $this->viewTrash($user);
    }

    /** Importar desde un archivo (RF-M2-08): solo el Administrador. */
    public function importar(User $user): bool
    {
        return $user->hasRole(Rol::AdministradorOrganizacion->value);
    }

    /** Saldos y estados de sus inscripciones (RF-M2-06): quien gestiona participantes, no el Registro de entrada. */
    public function verHistorial(User $user, Participante $participante): bool
    {
        return $this->view($user, $participante);
    }
}
