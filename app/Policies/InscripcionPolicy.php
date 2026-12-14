<?php

namespace App\Policies;

use App\Models\Inscripcion;
use App\Models\Participante;
use App\Models\User;

/**
 * Matriz §8.4: las ven quienes ven el listado de participantes (Administrador, Organizador y Registro de entrada);
 * las gestionan el Administrador y el Organizador. Eliminar, la papelera y restaurar son del Administrador (RN-42).
 * El aislamiento no es de esta policy: lo hace `DelEventoScope`.
 */
class InscripcionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('viewAny', Participante::class);
    }

    public function view(User $user, Inscripcion $inscripcion): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('create', Participante::class);
    }

    public function update(User $user, Inscripcion $inscripcion): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Inscripcion $inscripcion): bool
    {
        return $this->viewTrash($user);
    }

    public function viewTrash(User $user): bool
    {
        return $user->can('viewTrash', Participante::class);
    }

    public function restore(User $user, Inscripcion $inscripcion): bool
    {
        return $this->viewTrash($user);
    }

    public function cambiarEstado(User $user, Inscripcion $inscripcion): bool
    {
        return $this->create($user);
    }

    public function exonerar(User $user, Inscripcion $inscripcion): bool
    {
        return $this->create($user);
    }

    /** RF-M7-07: invalida un gafete ya entregado, así que es solo del Administrador. */
    public function regenerarQr(User $user, Inscripcion $inscripcion): bool
    {
        return $this->viewTrash($user);
    }

    /** RF-M7-03: los de todo un evento. */
    public function generarGafetes(User $user): bool
    {
        return $this->create($user);
    }

    /** RF-M7-01: lo emiten el Administrador y el Organizador. */
    public function gafete(User $user, Inscripcion $inscripcion): bool
    {
        return $this->create($user);
    }
}
