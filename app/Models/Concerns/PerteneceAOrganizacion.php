<?php

namespace App\Models\Concerns;

use App\Models\Scopes\OrganizacionScope;
use App\Support\Inquilino;
use LogicException;

/**
 * Para las entidades con `id_organizacion` propio (Sede, TipoEvento, Evento,
 * Participante): aplica el Global Scope y fija la organización al crear.
 *
 * - Al crear, la organización es la del inquilino. No se puede crear sin
 *   inquilino ni en una organización distinta de la suya.
 * - Una vez creado, `id_organizacion` no se cambia.
 *
 * La columna no es asignable en masa: no va en el `#[Fillable]`.
 */
trait PerteneceAOrganizacion
{
    public static function bootPerteneceAOrganizacion(): void
    {
        static::addGlobalScope(new OrganizacionScope);

        static::creating(function (self $modelo): void {
            $inquilino = Inquilino::id();

            if ($inquilino === null) {
                throw new LogicException('No se puede crear '.class_basename($modelo).' sin una organización: no hay inquilino.');
            }

            if ($modelo->id_organizacion !== null && (int) $modelo->id_organizacion !== $inquilino) {
                throw new LogicException('No se puede crear '.class_basename($modelo).' en una organización distinta de la del inquilino.');
            }

            $modelo->id_organizacion = $inquilino;
        });

        static::updating(function (self $modelo): void {
            if ($modelo->isDirty('id_organizacion')) {
                throw new LogicException('La organización de '.class_basename($modelo).' no se puede cambiar.');
            }
        });
    }
}
