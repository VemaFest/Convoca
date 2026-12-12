<?php

namespace App\Services;

use App\Models\Plan;

class PlanService
{
    /**
     * Crea un plan con datos ya validados. El actor lo asigna ModelBase.
     *
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): Plan
    {
        return Plan::create($datos);
    }

    /**
     * Actualiza un plan con datos ya validados. El actor lo asigna ModelBase en
     * `updated_by`; `created_by` no se toca.
     *
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Plan $plan, array $datos): Plan
    {
        $plan->update($datos);

        return $plan;
    }

    /**
     * Manda el plan a la papelera. No toca nada más: las tarifas se alcanzan
     * siempre a través de su plan, así que un plan borrado las lleva consigo y
     * restaurarlo las devuelve, sin cascada lógica.
     */
    public function eliminar(Plan $plan): void
    {
        $plan->delete();
    }

    public function restaurar(Plan $plan): Plan
    {
        $plan->restore();

        return $plan;
    }
}
