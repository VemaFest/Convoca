<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * La auditoría (`created_by`) la asigna ModelBase con Auth::id(): hay que
 * autenticar a alguien antes de crear un plan.
 *
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre_plan' => fake()->unique()->words(2, true),
            'max_eventos' => fake()->numberBetween(50, 100),
            'max_participantes' => fake()->numberBetween(50, 2000),
            'incluye_gafetes' => false,
            'incluye_informes' => false,
        ];
    }

    public function sinLimites(): static
    {
        return $this->state(['max_eventos' => null, 'max_participantes' => null]);
    }

    public function completo(): static
    {
        return $this->state(['incluye_gafetes' => true, 'incluye_informes' => true]);
    }
}
