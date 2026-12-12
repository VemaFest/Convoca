<?php

namespace Database\Factories;

use App\Models\Organizacion;
use App\Models\TipoEvento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * La auditoría (`created_by`) la asigna ModelBase con Auth::id(): hay que
 * autenticar a alguien antes de crear un tipo de evento. Por omisión se crea una
 * organización nueva; para elegirla, `deOrganizacion()`.
 *
 * @extends Factory<TipoEvento>
 */
class TipoEventoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_organizacion' => fn () => Organizacion::factory()->create()->id_organizacion,
            'nombre_tipo_evento' => fake()->unique()->words(2, true),
        ];
    }

    public function deOrganizacion(Organizacion $organizacion): static
    {
        return $this->state(['id_organizacion' => $organizacion->id_organizacion]);
    }
}
