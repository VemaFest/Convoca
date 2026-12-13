<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\EstadoEvento;
use App\Models\TipoEvento;
use App\Support\Bloqueo;

/**
 * Altas y bajas de los tipos de evento de la organización en la que se actúa. La organización la fija
 * `PerteneceAOrganizacion` desde el inquilino, nunca la petición; el actor lo asigna ModelBase.
 */
class TipoEventoService
{
    /**
     * @param  array{nombre_tipo_evento: string}  $datos
     */
    public function crear(array $datos): TipoEvento
    {
        return TipoEvento::create($datos);
    }

    /**
     * @param  array{nombre_tipo_evento: string}  $datos
     */
    public function actualizar(TipoEvento $tipo, array $datos): TipoEvento
    {
        $tipo->update($datos);

        return $tipo;
    }

    /**
     * RN-36: no se elimina mientras la use un evento sin terminar (Borrador, Abierto o Cerrado). Los
     * Finalizados y Cancelados no bloquean: el borrado es suave y siguen nombrando lo que usaron.
     *
     * @throws ReglaDeNegocio
     */
    public function eliminar(TipoEvento $tipo): void
    {
        // Bloqueado antes de contar: quien crea o edita un evento con él toma el mismo bloqueo.
        Bloqueo::sobre([$tipo], function () use ($tipo): void {
            $eventos = $tipo->eventos()->whereNotIn('id_estado_evento', EstadoEvento::TERMINALES)->count();

            if ($eventos > 0) {
                throw new ReglaDeNegocio("No se puede eliminar: lo usan {$eventos} evento(s) sin terminar. Cambiales el tipo o mandalos a la papelera primero.");
            }

            $tipo->delete();
        });
    }

    public function restaurar(TipoEvento $tipo): TipoEvento
    {
        $tipo->restore();

        return $tipo;
    }
}
