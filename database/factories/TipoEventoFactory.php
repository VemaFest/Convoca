<?php

namespace Database\Factories;

use App\Models\Organizacion;
use App\Models\TipoEvento;
use App\Support\Inquilino;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * La auditoría (`created_by`) la asigna ModelBase con Auth::id(): hay que
 * autenticar a alguien antes de crear un tipo de evento.
 *
 * `id_organizacion` no es asignable en masa y lo fija el trait al crear, a partir
 * del inquilino. Por eso `create()` crea el tipo DENTRO de la organización
 * elegida (`deOrganizacion()`, o una nueva por omisión) con `Inquilino::como()`.
 *
 * @extends Factory<TipoEvento>
 */
class TipoEventoFactory extends Factory
{
    private ?Organizacion $organizacion = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre_tipo_evento' => fake()->unique()->words(2, true),
        ];
    }

    public function deOrganizacion(Organizacion $organizacion): static
    {
        $copia = clone $this;
        $copia->organizacion = $organizacion;

        return $copia;
    }

    /**
     * Factory::state() crea una instancia nueva: la organización elegida tiene que viajar con ella.
     *
     * @param  array<string, mixed>  $arguments
     */
    protected function newInstance(array $arguments = []): static
    {
        $nueva = parent::newInstance($arguments);
        $nueva->organizacion = $this->organizacion;

        return $nueva;
    }

    /**
     * @param  (callable(array<string, mixed>): array<string, mixed>)|array<string, mixed>  $attributes
     */
    public function create($attributes = [], ?Model $parent = null)
    {
        $organizacion = $this->organizacion ?? Organizacion::factory()->create();

        return Inquilino::como($organizacion, fn () => parent::create($attributes, $parent));
    }
}
