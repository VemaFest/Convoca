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
}
