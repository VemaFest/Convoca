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
}
