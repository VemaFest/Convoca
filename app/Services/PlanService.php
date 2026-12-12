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
}
