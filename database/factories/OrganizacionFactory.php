<?php

namespace Database\Factories;

use App\Models\Organizacion;
use App\Models\PlanTarifa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * La auditoría (`created_by`) la asigna ModelBase con Auth::id(): hay que
 * autenticar a alguien antes de crear una organización.
 *
 * El par (id_plan, id_modalidad) debe existir como tarifa. Por omisión se crea
 * una tarifa nueva (con su plan y su modalidad del catálogo real, ver
 * PlanTarifaFactory) y se comparte entre las organizaciones de esta factory.
 * Para elegir el par, `deTarifa()`.
 *
 * @extends Factory<Organizacion>
 */
class OrganizacionFactory extends Factory
{
    private ?PlanTarifa $tarifaPorOmision = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre_organizacion' => fake()->unique()->company(),
            'slug' => fake()->unique()->slug(2),
            'correo_contacto' => fake()->safeEmail(),
            'telefono' => fake()->numerify('####-####'),
            'logo_path' => null,
            'id_plan' => fn () => $this->tarifa()->id_plan,
            'id_modalidad' => fn () => $this->tarifa()->id_modalidad,
            'activa' => true,
            'fecha_vencimiento' => null,
        ];
    }

    /** Usa el par plan–modalidad de una tarifa que ya existe. */
    public function deTarifa(PlanTarifa $tarifa): static
    {
        return $this->state(['id_plan' => $tarifa->id_plan, 'id_modalidad' => $tarifa->id_modalidad]);
    }

    public function inactiva(): static
    {
        return $this->state(['activa' => false]);
    }

    private function tarifa(): PlanTarifa
    {
        return $this->tarifaPorOmision ??= PlanTarifa::factory()->create();
    }
}
