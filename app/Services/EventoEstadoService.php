<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Support\Bloqueo;

/**
 * Máquina de estados del evento (RF-M1-08, ERS §8.3): Borrador → Abierto → Cerrado → Finalizado, con Cancelado
 * alcanzable desde cualquiera de los tres primeros. No hay marcha atrás, y Finalizado y Cancelado son terminales.
 *
 * Es el único lugar que escribe `id_estado_evento`.
 */
class EventoEstadoService
{
    /** @var array<int, list<int>> */
    private const TRANSICIONES = [
        EstadoEvento::BORRADOR => [EstadoEvento::ABIERTO, EstadoEvento::CANCELADO],
        EstadoEvento::ABIERTO => [EstadoEvento::CERRADO, EstadoEvento::CANCELADO],
        EstadoEvento::CERRADO => [EstadoEvento::FINALIZADO, EstadoEvento::CANCELADO],
        EstadoEvento::FINALIZADO => [],
        EstadoEvento::CANCELADO => [],
    ];

    /**
     * Los estados a los que el evento puede pasar desde el suyo.
     *
     * @return list<int>
     */
    public function siguientes(Evento $evento): array
    {
        return self::TRANSICIONES[$evento->id_estado_evento] ?? [];
    }

    /**
     * @throws ReglaDeNegocio si el ciclo no permite pasar a ese estado
     */
    public function exigirTransicion(Evento $evento, int $nuevo): void
    {
        if (in_array($nuevo, $this->siguientes($evento), true)) {
            return;
        }

        $destino = EstadoEvento::findOrFail($nuevo)->nombre_estado_evento;

        throw new ReglaDeNegocio("Un evento {$evento->estado->nombre_estado_evento} no puede pasar a {$destino}.");
    }

    public function cambiar(Evento $evento, int $nuevo): Evento
    {
        // El evento que llega de la ruta pudo haberse cancelado mientras tanto: se decide sobre la fila bloqueada.
        return Bloqueo::sobre([$evento], function () use ($evento, $nuevo): Evento {
            $this->exigirTransicion($evento, $nuevo);

            $evento->id_estado_evento = $nuevo;
            $evento->save();

            return $evento->load('estado');
        });
    }
}
