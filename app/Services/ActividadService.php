<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\ActividadEvento;
use App\Models\Evento;

/**
 * Escrituras de la agenda, compartidas por la web y la API. RN-35: la de un evento Finalizado o Cancelado es de
 * solo lectura.
 */
class ActividadService
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(Evento $evento, array $datos): ActividadEvento
    {
        $this->exigirEditable($evento);

        return $evento->actividades()->create($datos);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(ActividadEvento $actividad, array $datos): ActividadEvento
    {
        $this->exigirEditable($actividad->evento);
        $actividad->update($datos);

        return $actividad;
    }

    public function eliminar(ActividadEvento $actividad): void
    {
        $this->exigirEditable($actividad->evento);
        $actividad->delete();
    }

    public function restaurar(ActividadEvento $actividad): ActividadEvento
    {
        $this->exigirEditable($actividad->evento);
        $actividad->restore();

        return $actividad;
    }

    public function exigirEditable(Evento $evento): void
    {
        if ($evento->esSoloLectura()) {
            throw new ReglaDeNegocio("La agenda de un evento {$evento->estado->nombre_estado_evento} es de solo lectura.");
        }
    }
}
