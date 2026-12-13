<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\Plan;
use App\Support\Bloqueo;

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
        // Bloqueado antes de contar: quien pone una organización en el plan toma el mismo bloqueo.
        Bloqueo::sobre([$plan], function () use ($plan): void {
            $usan = $plan->organizaciones()->count();

            if ($usan > 0) {
                throw new ReglaDeNegocio(
                    "No se puede eliminar el plan «{$plan->nombre_plan}»: ".($usan === 1 ? 'lo usa 1 organización' : "lo usan {$usan} organizaciones")
                    .'. Cambiales el plan primero.'
                );
            }

            $plan->delete();
        });
    }

    public function restaurar(Plan $plan): Plan
    {
        $plan->restore();

        return $plan;
    }
}
