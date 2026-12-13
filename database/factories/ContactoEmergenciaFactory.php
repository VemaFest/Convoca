<?php

namespace Database\Factories;

use App\Models\ContactoEmergencia;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Support\Inquilino;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * La auditoría (`created_by`) la asigna ModelBase con Auth::id(): hay que autenticar a alguien antes.
 *
 * `deParticipante()` cuelga el contacto de ese participante, dentro de su organización. Sin él se crea uno nuevo en
 * una organización nueva.
 *
 * @extends Factory<ContactoEmergencia>
 */
class ContactoEmergenciaFactory extends Factory
{
    private ?Participante $participante = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_participante' => $this->participante?->getKey(),
            'nombre_contacto' => fake()->name(),
            'parentesco' => fake()->randomElement(['Madre', 'Padre', 'Cónyuge', 'Hermana', 'Hermano']),
            'telefono' => fake()->numerify('9###-####'),
        ];
    }

    public function deParticipante(Participante $participante): static
    {
        $copia = clone $this;
        $copia->participante = $participante;

        return $copia;
    }

    /**
     * Factory::state() crea una instancia nueva: el participante elegido tiene que viajar con ella.
     *
     * @param  array<string, mixed>  $arguments
     */
    protected function newInstance(array $arguments = []): static
    {
        $nueva = parent::newInstance($arguments);
        $nueva->participante = $this->participante;

        return $nueva;
    }

    /**
     * @param  (callable(array<string, mixed>): array<string, mixed>)|array<string, mixed>  $attributes
     */
    public function create($attributes = [], ?Model $parent = null)
    {
        if ($this->participante === null) {
            return $this->deParticipante(Participante::factory()->deOrganizacion(Organizacion::factory()->create())->create())->create($attributes, $parent);
        }

        $organizacion = Organizacion::findOrFail($this->participante->id_organizacion);

        return Inquilino::como($organizacion, fn () => parent::create($attributes, $parent));
    }
}
