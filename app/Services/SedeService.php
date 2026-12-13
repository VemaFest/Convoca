<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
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

    /**
     * RN-36: no se elimina mientras la use algún evento fuera de la papelera.
     *
     * @throws ReglaDeNegocio
     */
    public function eliminar(Sede $sede): void
    {
        $eventos = $sede->eventos()->count();

        if ($eventos > 0) {
            throw new ReglaDeNegocio("No se puede eliminar: la usan {$eventos} evento(s). Cambiales la sede o mandalos a la papelera primero.");
        }

        $sede->delete();
    }

    public function restaurar(Sede $sede): Sede
    {
        $sede->restore();

        return $sede;
    }
}
