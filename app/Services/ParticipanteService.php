<?php

namespace App\Services;

use App\Models\Participante;

/**
 * Escrituras de participantes, compartidas por la web y la API.
 */
class ParticipanteService
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): Participante
    {
        return Participante::create($datos);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Participante $participante, array $datos): Participante
    {
        $participante->update($datos);

        return $participante;
    }

    public function eliminar(Participante $participante): void
    {
        $participante->delete();
    }

    public function restaurar(Participante $participante): Participante
    {
        $participante->restore();

        return $participante;
    }
}
