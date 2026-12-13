<?php

namespace App\Policies;

use App\Models\Pago;
use App\Models\Participante;
use App\Models\User;

/**
 * Matriz §8.4: los ven y registran el Administrador y el Organizador; anular, la papelera y restaurar son del
 * Administrador. Registro de entrada no tiene acceso a pagos. El aislamiento no es de esta policy: lo hace
 * `DeLaInscripcionScope`.
 */
class PagoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('create', Participante::class);
    }

    /** Un pago anulado está en la papelera: su comprobante lo ve quien ve la papelera. */
    public function view(User $user, Pago $pago): bool
    {
        return $pago->trashed() ? $this->viewTrash($user) : $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /** Un pago no se edita: se anula y se registra de nuevo. */
    public function update(User $user, Pago $pago): bool
    {
        return false;
    }

    public function delete(User $user, Pago $pago): bool
    {
        return $this->viewTrash($user);
    }

    public function viewTrash(User $user): bool
    {
        return $user->can('viewTrash', Participante::class);
    }

    public function restore(User $user, Pago $pago): bool
    {
        return $this->viewTrash($user);
    }
}
