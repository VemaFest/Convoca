<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use LogicException;
use Spatie\Permission\Contracts\PermissionsTeamResolver;

/**
 * El equipo de Spatie es el inquilino: la misma fuente única que el Global Scope
 * (`Inquilino::id()`), nunca `users.id_organizacion` leído directo. Así un
 * Superadministrador que actúa dentro de la organización X resuelve sus roles y
 * permisos en el equipo X, igual que ve los datos de X.
 *
 * Sin inquilino (usuario sin sesión o Superadministrador que no ha entrado a
 * ninguna organización) el equipo es 0, la plataforma: `model_has_roles` no admite
 * NULL en el equipo porque forma parte de su llave primaria.
 *
 * El equipo NO se fija a mano. `setPermissionsTeamId()` con un valor lanza
 * excepción: se usa `Inquilino::como()`, que además restablece el equipo al salir.
 * Con `null` no hace nada (Octane lo llama al limpiar entre peticiones).
 */
class EquipoDePermisos implements PermissionsTeamResolver
{
    public const PLATAFORMA = 0;

    public function getPermissionsTeamId(): int|string|null
    {
        return Inquilino::id() ?? self::PLATAFORMA;
    }

    public function setPermissionsTeamId(int|string|Model|null $id): void
    {
        if ($id !== null) {
            throw new LogicException('El equipo de permisos es el inquilino: se fija con Inquilino::como(), no con setPermissionsTeamId().');
        }
    }
}
