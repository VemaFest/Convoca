<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Support\Bloqueo;

class PlanTarifaService
{
    /**
     * Crea la tarifa de un plan con datos ya validados. El plan viene de la ruta.
     *
     * @param  array{id_modalidad: int, precio?: ?string}  $datos
     */
    public function crear(Plan $plan, array $datos): PlanTarifa
    {
        return PlanTarifa::create([
            'id_plan' => $plan->id_plan,
            'id_modalidad' => $datos['id_modalidad'],
            'precio' => $datos['precio'] ?? null,
        ]);
    }

    /**
     * Manda la tarifa a la papelera. La pareja (plan, modalidad) sigue ocupada
     * para el UNIQUE: se libera restaurando, no creando otra.
     */
    public function eliminar(PlanTarifa $tarifa): void
    {
        // Bloqueada antes de contar: quien pone una organización en esta tarifa toma el mismo bloqueo.
        Bloqueo::sobre([$tarifa], function () use ($tarifa): void {
            $usan = $tarifa->organizacionesQueLaUsan()->count();

            if ($usan > 0) {
                throw new ReglaDeNegocio(
                    'No se puede eliminar la tarifa «'.$tarifa->modalidad->nombre_modalidad.'»: '
                    .($usan === 1 ? 'la usa 1 organización' : "la usan {$usan} organizaciones")
                    .'. Cambiales la modalidad o el plan primero.'
                );
            }

            $tarifa->delete();
        });
    }

    public function restaurar(PlanTarifa $tarifa): PlanTarifa
    {
        $tarifa->restore();

        return $tarifa;
    }

    /**
     * Cambia el precio. El plan y la modalidad no se tocan.
     *
     * @param  array{precio?: ?string}  $datos
     */
    public function actualizar(PlanTarifa $tarifa, array $datos): PlanTarifa
    {
        $tarifa->update(['precio' => $datos['precio'] ?? null]);

        return $tarifa;
    }
}
