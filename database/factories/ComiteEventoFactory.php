<?php

namespace Database\Factories;

use App\Models\ComiteEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Support\Inquilino;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * La auditoría (`created_by`) la asigna ModelBase con Auth::id(): hay que autenticar a alguien antes.
 *
 * `deEvento()` cuelga el comité de ese evento, dentro de su organización. Sin él se crea un evento nuevo en una
 * organización nueva.
 *
 * @extends Factory<ComiteEvento>
 */
class ComiteEventoFactory extends Factory
{
    private ?Evento $evento = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_evento' => $this->evento?->getKey(),
            'nombre_comite' => 'Comité de '.fake()->unique()->words(2, true),
            'descripcion' => fake()->sentence(),
        ];
    }

    public function deEvento(Evento $evento): static
    {
        $copia = clone $this;
        $copia->evento = $evento;

        return $copia;
    }

    /**
     * Factory::state() crea una instancia nueva: el evento elegido tiene que viajar con ella.
     *
     * @param  array<string, mixed>  $arguments
     */
    protected function newInstance(array $arguments = []): static
    {
        $nueva = parent::newInstance($arguments);
        $nueva->evento = $this->evento;

        return $nueva;
    }

    /**
     * @param  (callable(array<string, mixed>): array<string, mixed>)|array<string, mixed>  $attributes
     */
    public function create($attributes = [], ?Model $parent = null)
    {
        if ($this->evento === null) {
            return $this->deEvento(Evento::factory()->deOrganizacion(Organizacion::factory()->create())->create())->create($attributes, $parent);
        }

        $organizacion = Organizacion::findOrFail($this->evento->id_organizacion);

        return Inquilino::como($organizacion, fn () => parent::create($attributes, $parent));
    }
}
