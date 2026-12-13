<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\EstadoEvento;
use App\Models\Sede;
use App\Support\Bloqueo;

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
     * RN-36: no se elimina mientras la use un evento sin terminar (Borrador, Abierto o Cerrado). Los
     * Finalizados y Cancelados no bloquean: el borrado es suave y siguen nombrando lo que usaron.
     *
     * @throws ReglaDeNegocio
     */
    public function eliminar(Sede $sede): void
    {
        // Bloqueada antes de contar: quien crea o edita un evento con ella toma el mismo bloqueo.
        Bloqueo::sobre([$sede], function () use ($sede): void {
            $eventos = $sede->eventos()->whereNotIn('id_estado_evento', EstadoEvento::TERMINALES)->count();

            if ($eventos > 0) {
                throw new ReglaDeNegocio("No se puede eliminar: la usan {$eventos} evento(s) sin terminar. Cambiales la sede o mandalos a la papelera primero.");
            }

            $sede->delete();
        });
    }

    public function restaurar(Sede $sede): Sede
    {
        $sede->restore();

        return $sede;
    }
}
