<?php

namespace App\Services;

use App\Models\Sede;

/**
 * Altas y bajas de las sedes de la organización en la que se actúa. La organización la fija
 * `PerteneceAOrganizacion` desde el inquilino, nunca la petición; el actor lo asigna ModelBase.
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
}
