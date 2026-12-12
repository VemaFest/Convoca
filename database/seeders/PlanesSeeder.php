<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use LogicException;

/**
 * Siembra los tres planes iniciales de la fase 7 de docs/convoca_db_v2.sql.
 *
 * Son los valores INICIALES. El .sql marca los límites como ejemplos y el
 * Superadministrador puede cambiarlos desde la pantalla (RF-M0-01): que un plan
 * tenga hoy un límite distinto al del documento es normal y no se «corrige» acá.
 *
 * Por eso la siembra solo CREA lo que falta y nunca actualiza lo que ya existe:
 * volver a sembrar no revierte los cambios hechos desde la aplicación. Tampoco
 * revive un plan que esté en la papelera. Los ids son fijos porque otras tablas
 * dependen de ellos (plan_tarifas).
 */
class PlanesSeeder extends Seeder
{
    /**
     * @var array<int, array<string, mixed>>
     */
    private const PLANES = [
        1 => ['nombre_plan' => 'Gratuito', 'max_eventos' => 2, 'max_participantes' => 100, 'incluye_gafetes' => false, 'incluye_informes' => false],
        2 => ['nombre_plan' => 'Estándar', 'max_eventos' => 12, 'max_participantes' => 1000, 'incluye_gafetes' => true, 'incluye_informes' => true],
        3 => ['nombre_plan' => 'Por evento', 'max_eventos' => 1, 'max_participantes' => 500, 'incluye_gafetes' => true, 'incluye_informes' => true],
    ];

    public function run(): void
    {
        $actor = User::whereNull('id_organizacion')->orderBy('id')->first()
            ?? throw new LogicException('Falta el Superadministrador: ejecuta SuperadministradorSeeder primero.');

        Auth::setUser($actor);

        try {
            foreach (self::PLANES as $id => $valores) {
                if (Plan::withTrashed()->whereKey($id)->exists()) {
                    continue;
                }

                $plan = new Plan($valores);
                $plan->forceFill(['id_plan' => $id])->save();
            }
        } finally {
            Auth::forgetGuards();
        }
    }
}
