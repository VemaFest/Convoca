<?php

namespace Database\Seeders;

use App\Models\PlanTarifa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use LogicException;

/**
 * Siembra las cuatro tarifas iniciales de la fase 7 de docs/convoca_db_v2.sql.
 *
 * Solo la del plan Gratuito lleva precio (0). Las otras tres quedan en NULL a
 * propósito: no es un dato que falte, es una decisión de negocio pendiente (los
 * precios se fijan según el costo del hosting) y la interfaz las muestra como
 * «Por definir». Sin estas filas no se puede crear una organización: la llave
 * foránea compuesta a plan_tarifas lo impide.
 *
 * Igual que PlanesSeeder, solo CREA lo que falta: volver a sembrar no revierte un
 * precio que el Superadministrador ya definió, ni revive una tarifa de la papelera.
 * La pareja (plan, modalidad) es la identidad. Requiere los planes y las
 * modalidades ya sembrados.
 */
class PlanTarifasSeeder extends Seeder
{
    /**
     * [id_plan, id_modalidad, precio]
     *
     * @var array<int, array{0: int, 1: int, 2: ?int}>
     */
    private const TARIFAS = [
        [1, 1, 0],     // Gratuito · Gratuito
        [2, 2, null],  // Estándar · Mensual: por definir
        [2, 3, null],  // Estándar · Anual: por definir
        [3, 4, null],  // Por evento · Por evento: por definir
    ];

    public function run(): void
    {
        $actor = User::whereNull('id_organizacion')->orderBy('id')->first()
            ?? throw new LogicException('Falta el Superadministrador: ejecuta SuperadministradorSeeder primero.');

        Auth::setUser($actor);

        try {
            foreach (self::TARIFAS as [$plan, $modalidad, $precio]) {
                $existe = PlanTarifa::withTrashed()
                    ->where('id_plan', $plan)
                    ->where('id_modalidad', $modalidad)
                    ->exists();

                if ($existe) {
                    continue;
                }

                PlanTarifa::create(['id_plan' => $plan, 'id_modalidad' => $modalidad, 'precio' => $precio]);
            }
        } finally {
            Auth::forgetGuards();
        }
    }
}
