<?php

namespace App\Services;

use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\Plan;
use App\Support\Inquilino;

/**
 * Límites del plan de la organización en la que se actúa (RN-08). Un límite nulo significa sin límite.
 *
 * Para `max_eventos` cuentan todos los eventos fuera de la papelera, en cualquier estado; para `max_participantes`,
 * todos los participantes fuera de la papelera.
 */
class LimiteDelPlan
{
    /**
     * El aviso si ya no cabe otro evento, o null si cabe.
     *
     * Con `$bloquear`, se toma la fila de la organización hasta el fin de la transacción: dos altas a la vez
     * contarían lo mismo y entrarían las dos. Solo tiene sentido dentro de una transacción.
     */
    public function avisoDeEventos(bool $bloquear = false): ?string
    {
        $plan = $this->plan($bloquear);

        if ($plan->max_eventos === null || Evento::query()->count() < $plan->max_eventos) {
            return null;
        }

        return "Tu plan «{$plan->nombre_plan}» permite hasta {$plan->max_eventos} evento(s) y ya los tenés. Mandá a la papelera alguno que no uses o pedí un plan mayor.";
    }

    /** Como `avisoDeEventos()`, para los participantes. */
    public function avisoDeParticipantes(bool $bloquear = false): ?string
    {
        $plan = $this->plan($bloquear);

        if ($plan->max_participantes === null || Participante::query()->count() < $plan->max_participantes) {
            return null;
        }

        return "Tu plan «{$plan->nombre_plan}» permite hasta {$plan->max_participantes} participante(s) y ya los tenés. Mandá a la papelera alguno que no uses o pedí un plan mayor.";
    }

    private function plan(bool $bloquear): Plan
    {
        return Organizacion::query()
            ->when($bloquear, fn ($consulta) => $consulta->lockForUpdate())
            ->findOrFail(Inquilino::id())
            ->plan;
    }
}
