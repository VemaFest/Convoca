<?php

namespace App\Queries;

use App\Models\Evento;

/**
 * Presentes y ausentes salen de `vista_asistencia_evento` (CLAUDE.md §3.2), unida a una consulta del modelo para que
 * el filtro de organización se aplique.
 */
class AsistenciaQuery
{
    /**
     * Ingresos frente a inscripciones Confirmadas (RF-M4-10).
     *
     * @return array{presentes: int, confirmadas: int}
     */
    public function totales(Evento $evento): array
    {
        $fila = Evento::query()
            ->join('vista_asistencia_evento as v', 'v.id_evento', '=', 'eventos.id_evento')
            ->whereKey($evento->getKey())
            ->toBase()
            ->selectRaw('COUNT(*) as confirmadas, COUNT(v.fecha_hora_entrada) as presentes')
            ->first();

        return ['presentes' => (int) $fila->presentes, 'confirmadas' => (int) $fila->confirmadas];
    }
}
