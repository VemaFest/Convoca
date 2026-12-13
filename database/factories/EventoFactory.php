<?php

namespace Database\Factories;

use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Sede;
use App\Models\TipoEvento;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * La auditoría (`created_by`) la asigna ModelBase con Auth::id(): hay que autenticar a alguien antes.
 *
 * `create()` crea el evento DENTRO de la organización elegida (`deOrganizacion()`, o una nueva por omisión)
 * con `Inquilino::como()`, y el tipo por omisión es de esa misma organización. La suite no siembra los
 * catálogos: el estado se toma de la siembra real y se crea si falta.
 *
 * Por omisión: Borrador, sin sede, sin límite de cupo y gratuito.
 *
 * @extends Factory<Evento>
 */
class EventoFactory extends Factory
{
    private ?Organizacion $organizacion = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $inicio = now()->addWeek()->startOfHour();

        return [
            'id_tipo_evento' => fn () => TipoEvento::factory()->deOrganizacion($this->organizacionElegida())->create()->getKey(),
            'id_sede' => null,
            'id_estado_evento' => fn () => self::asegurarEstado(EstadoEvento::BORRADOR),
            'nombre_evento' => fake()->unique()->words(3, true),
            'descripcion' => fake()->sentence(),
            'fecha_inicio' => $inicio,
            'fecha_fin' => $inicio->copy()->addHours(3),
            'cupo' => null,
            'costo' => 0,
        ];
    }

    public function deOrganizacion(Organizacion $organizacion): static
    {
        $copia = clone $this;
        $copia->organizacion = $organizacion;

        return $copia;
    }

    /** Elige el estado del catálogo por su id (constantes de EstadoEvento). */
    public function enEstado(int $id): static
    {
        return $this->state(['id_estado_evento' => fn () => self::asegurarEstado($id)]);
    }

    /** Con una sede nueva de la misma organización del evento. */
    public function conSede(): static
    {
        return $this->state(['id_sede' => fn () => Sede::factory()->deOrganizacion($this->organizacionElegida())->create()->getKey()]);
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
        // Sin organización elegida se crea una, en una copia: la misma factory reutilizada no la arrastra.
        if ($this->organizacion === null) {
            return $this->deOrganizacion(Organizacion::factory()->create())->create($attributes, $parent);
        }

        return Inquilino::como($this->organizacion, fn () => parent::create($attributes, $parent));
    }

    /**
     * La organización en la que se está creando: la elegida o, con `make()`, la del inquilino (sin ninguna, una nueva).
     */
    private function organizacionElegida(): Organizacion
    {
        return $this->organizacion ?? Organizacion::find(Inquilino::id()) ?? Organizacion::factory()->create();
    }

    private static function asegurarEstado(int $id): int
    {
        $nombre = CatalogosSeeder::CATALOGOS[EstadoEvento::class][$id]
            ?? throw new \InvalidArgumentException("No existe el estado de evento $id en el catálogo.");

        if (! EstadoEvento::withTrashed()->whereKey($id)->exists()) {
            (new EstadoEvento)->forceFill(['id_estado_evento' => $id, 'nombre_estado_evento' => $nombre])->save();
        }

        return $id;
    }
}
