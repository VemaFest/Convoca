<?php

namespace Database\Factories;

use App\Models\ActividadEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Support\Inquilino;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * La auditoría (`created_by`) la asigna ModelBase con Auth::id(): hay que autenticar a alguien antes.
 *
 * `deEvento()` cuelga la actividad de ese evento, dentro de su organización, en su primera hora. Sin él se crea
 * un evento nuevo en una organización nueva.
 *
 * @extends Factory<ActividadEvento>
 */
class ActividadEventoFactory extends Factory
{
    private ?Evento $evento = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $inicio = $this->evento?->fecha_inicio ?? now()->addWeek()->startOfHour();

        return [
            'id_evento' => $this->evento?->getKey(),
            'titulo' => fake()->unique()->words(3, true),
            'expositor' => fake()->name(),
            'lugar' => 'Salón principal',
            'fecha_hora_inicio' => $inicio,
            'fecha_hora_fin' => $inicio->copy()->addHour(),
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
