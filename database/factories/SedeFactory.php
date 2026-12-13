<?php

namespace Database\Factories;

use App\Models\Organizacion;
use App\Models\Sede;
use App\Support\Inquilino;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * La auditoría (`created_by`) la asigna ModelBase con Auth::id(): hay que
 * autenticar a alguien antes de crear una sede.
 *
 * `id_organizacion` no es asignable en masa y lo fija el trait al crear, a partir
 * del inquilino. Por eso `create()` crea la sede DENTRO de la organización elegida
 * (`deOrganizacion()`, o una nueva por omisión) con `Inquilino::como()`.
 *
 * Por omisión la sede no tiene coordenadas; `conCoordenadas()` las pone.
 *
 * @extends Factory<Sede>
 */
class SedeFactory extends Factory
{
    private ?Organizacion $organizacion = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre_sede' => fake()->unique()->company(),
            'direccion' => fake()->streetAddress(),
            'latitud' => null,
            'longitud' => null,
        ];
    }

    public function conCoordenadas(string $latitud = '14.081700', string $longitud = '-87.206800'): static
    {
        return $this->state(['latitud' => $latitud, 'longitud' => $longitud]);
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
