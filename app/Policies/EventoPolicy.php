<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Evento;
use App\Models\User;

/**
 * Eventos (matriz §8.4, «Eventos y agenda»): los gestionan el Administrador de organización y el Organizador,
 * incluida la baja (la matriz no le pone la nota que sí lleva en sedes y tipos). La papelera y restaurar son
 * del Administrador («Auditoría y papelera»). Registro de entrada y Participante no entran.
 *
 * El Superadministrador pasa por `Gate::before`, dentro de la organización en la que actúa. El aislamiento
 * entre organizaciones no es de esta policy: lo hace el Global Scope (404 antes de llegar acá).
 */
class EventoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([Rol::AdministradorOrganizacion->value, Rol::Organizador->value]);
    }

    public function view(User $user, Evento $evento): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Evento $evento): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Evento $evento): bool
    {
        return $this->viewAny($user);
    }

    public function viewTrash(User $user): bool
    {
        return $user->hasRole(Rol::AdministradorOrganizacion->value);
    }

    public function restore(User $user, Evento $evento): bool
    {
        return $user->hasRole(Rol::AdministradorOrganizacion->value);
    }

    /** RF-M1-14: duplicar es crear uno nuevo a partir de este. */
    public function duplicar(User $user, Evento $evento): bool
    {
        return $this->create($user);
    }

    /** Verbo propio del dominio (RF-M1-08): quien gestiona el evento lo mueve en su ciclo. */
    public function cambiarEstado(User $user, Evento $evento): bool
    {
        return $this->viewAny($user);
    }
}
