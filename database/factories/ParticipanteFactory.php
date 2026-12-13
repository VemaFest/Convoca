<?php

namespace Database\Factories;

use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\Sexo;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * La auditoría (`created_by`) la asigna ModelBase con Auth::id(): hay que autenticar a alguien antes.
 *
 * `create()` crea el participante DENTRO de la organización elegida (`deOrganizacion()`, o una nueva por omisión).
 * La suite no siembra los catálogos: el sexo se crea si falta.
 *
 * @extends Factory<Participante>
 */
class ParticipanteFactory extends Factory
{
    private ?Organizacion $organizacion = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'identidad' => fake()->unique()->numerify('#############'),
            'correo_electronico' => fake()->unique()->safeEmail(),
            'telefono' => fake()->numerify('####-####'),
            'fecha_nacimiento' => '2000-01-15',
            'id_sexo' => fn () => self::asegurarSexo(1),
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

    public static function asegurarSexo(int $id): int
    {
        if (! Sexo::withTrashed()->whereKey($id)->exists()) {
            (new Sexo)->forceFill(['id_sexo' => $id, 'nombre_sexo' => CatalogosSeeder::CATALOGOS[Sexo::class][$id]])->save();
        }

        return $id;
    }
}
