<?php

namespace App\Services;

use App\Models\Evento;

/**
 * El cupo de un evento (RN-03, RN-04). Cuántos confirmados hay y cuántos lugares quedan se leen de
 * `vista_eventos_resumen` (CLAUDE.md §3.2): solo las Confirmadas ocupan.
 */
class CupoService
{
    /**
     * Bloquea la fila del evento hasta que termine la transacción, para que dos altas a la vez no se lleven el
     * mismo último lugar. Va ANTES de cualquier otra lectura de la transacción: la primera lectura sin bloqueo es
     * la que fija lo que se ve después.
     */
    public function bloquear(Evento $evento): void
    {
        Evento::query()->whereKey($evento->getKey())->lockForUpdate()->value('id_evento');
    }

    public function hayLugar(Evento $evento): bool
    {
        $libres = $this->disponibles($evento);

        return $libres === null || $libres > 0;
    }

    /** Lugares libres, o null si el evento no tiene límite de cupo. */
    public function disponibles(Evento $evento): ?int
    {
        $libres = $this->resumen($evento, 'r.cupos_disponibles');

        return $libres === null ? null : max(0, (int) $libres);
    }

    public function confirmados(Evento $evento): int
    {
        return (int) $this->resumen($evento, 'r.inscritos_confirmados');
    }

    private function resumen(Evento $evento, string $columna): mixed
    {
        return Evento::query()->join('vista_eventos_resumen as r', 'r.id_evento', '=', 'eventos.id_evento')
            ->whereKey($evento->getKey())
            ->value($columna);
    }
}
