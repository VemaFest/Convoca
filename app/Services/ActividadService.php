<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\ActividadEvento;
use App\Models\Evento;
use App\Support\Bloqueo;
use Closure;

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
        return $this->enEventoEditable($evento, fn (): ActividadEvento => $evento->actividades()->create($datos));
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(ActividadEvento $actividad, array $datos): ActividadEvento
    {
        return $this->enEventoEditable($actividad->evento, function () use ($actividad, $datos): ActividadEvento {
            $actividad->update($datos);

            return $actividad;
        });
    }

    public function eliminar(ActividadEvento $actividad): void
    {
        $this->enEventoEditable($actividad->evento, fn () => $actividad->delete());
    }

    public function restaurar(ActividadEvento $actividad): ActividadEvento
    {
        return $this->enEventoEditable($actividad->evento, function () use ($actividad): ActividadEvento {
            $actividad->restore();

            return $actividad;
        });
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $accion
     * @return T
     */
    private function enEventoEditable(Evento $evento, Closure $accion): mixed
    {
        return Bloqueo::sobre([$evento], function () use ($evento, $accion): mixed {
            $this->exigirEditable($evento);

            return $accion();
        });
    }

    public function exigirEditable(Evento $evento): void
    {
        if ($evento->esSoloLectura()) {
            throw new ReglaDeNegocio("La agenda de un evento {$evento->estado->nombre_estado_evento} es de solo lectura.");
        }
    }
}
