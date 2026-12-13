<?php

namespace App\Services;

use App\Models\Sede;

/**
 * Altas y bajas de las sedes de la organización en la que se actúa. La organización la fija
 * `PerteneceAOrganizacion` desde el inquilino, nunca la petición; el actor lo asigna ModelBase.
 *
 * Baja de una sede con eventos: el ERS no tiene regla y no hay eventos todavía. Se decide en el bloque de
 * `eventos`, cuando haya contra qué validar (igual que la baja de un tipo de evento).
 */
class SedeService
{
    /**
     * @param  array{nombre_sede: string, direccion?: ?string, latitud?: ?string, longitud?: ?string}  $datos
     */
    public function crear(array $datos): Sede
    {
        return Sede::create($datos);
    }

    /**
     * @param  array{nombre_sede: string, direccion?: ?string, latitud?: ?string, longitud?: ?string}  $datos
     */
    public function actualizar(Sede $sede, array $datos): Sede
    {
        $sede->update($datos);

        return $sede;
    }

    public function eliminar(Sede $sede): void
    {
        $sede->delete();
    }

    public function restaurar(Sede $sede): Sede
    {
        $sede->restore();

        return $sede;
    }
}
