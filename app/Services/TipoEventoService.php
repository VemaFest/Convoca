<?php

namespace App\Services;

use App\Models\TipoEvento;

/**
 * Altas y bajas de los tipos de evento de la organización en la que se actúa. La organización la fija
 * `PerteneceAOrganizacion` desde el inquilino, nunca la petición; el actor lo asigna ModelBase.
 *
 * Baja de un tipo con eventos: el ERS no tiene regla y no hay eventos todavía. Se decide en el módulo 1,
 * cuando haya contra qué validar (igual que la baja de un plan con organizaciones).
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

    public function eliminar(TipoEvento $tipo): void
    {
        $tipo->delete();
    }

    public function restaurar(TipoEvento $tipo): TipoEvento
    {
        $tipo->restore();

        return $tipo;
    }
}
