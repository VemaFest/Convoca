<?php

namespace App\Policies;

use App\Models\Organizacion;
use App\Models\User;

/**
 * La organización es el inquilino, no algo contenido en uno: no lleva Global
 * Scope. Quién ve cuál lo decide esta policy (CLAUDE.md §3.1): el
 * Superadministrador todas; el Administrador de organización solo la suya.
 *
 * Mientras users no tenga id_organizacion ni roles, el único sujeto que existe
 * es el Superadministrador; la rama de «solo la suya» (ver y editar sus datos,
 * RF-M0-10) entra con el commit que agrega esa columna, junto con su prueba de
 * denegación. Crear, activar, borrar y restaurar son siempre del Superadministrador.
 */
class OrganizacionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esSuperadministrador();
    }

    public function view(User $user, Organizacion $organizacion): bool
    {
        return $user->esSuperadministrador();
    }

    public function create(User $user): bool
    {
        return $user->esSuperadministrador();
    }

    public function update(User $user, Organizacion $organizacion): bool
    {
        return $user->esSuperadministrador();
    }

    /**
     * Activar o suspender (RF-M0-05). Siempre del Superadministrador: el
     * Administrador de organización edita sus datos pero no puede cambiar su
     * propio estado (RF-M0-10).
     */
    public function cambiarEstado(User $user, Organizacion $organizacion): bool
    {
        return $user->esSuperadministrador();
    }

    public function delete(User $user, Organizacion $organizacion): bool
    {
        return $user->esSuperadministrador();
    }

    public function restore(User $user, Organizacion $organizacion): bool
    {
        return $user->esSuperadministrador();
    }
}
