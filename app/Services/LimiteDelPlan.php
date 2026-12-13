<?php

namespace App\Services;

use App\Models\Evento;
use App\Models\Organizacion;
use App\Support\Inquilino;

/**
 * Límites del plan de la organización en la que se actúa (RN-08). Un límite nulo significa sin límite.
 *
 * Para `max_eventos` cuentan todos los eventos fuera de la papelera, en cualquier estado.
 */
class LimiteDelPlan
{
    /**
     * El aviso si ya no cabe otro evento, o null si cabe.
     *
     * Con `$bloquear`, se toma la fila de la organización hasta el fin de la transacción: dos altas a la vez
     * contarían los mismos eventos y entrarían las dos. Solo tiene sentido dentro de una transacción.
     */
    public function avisoDeEventos(bool $bloquear = false): ?string
    {
        $plan = Organizacion::query()
            ->when($bloquear, fn ($consulta) => $consulta->lockForUpdate())
            ->findOrFail(Inquilino::id())
            ->plan;

        if ($plan->max_eventos === null || Evento::query()->count() < $plan->max_eventos) {
            return null;
        }

        return "Tu plan «{$plan->nombre_plan}» permite hasta {$plan->max_eventos} evento(s) y ya los tenés. Mandá a la papelera alguno que no uses o pedí un plan mayor.";
    }
}
