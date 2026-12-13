<?php

namespace Database\Factories;

use App\Models\ComiteEvento;
use App\Models\EstadoTarea;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\TareaComite;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * La auditoría (`created_by`) la asigna ModelBase con Auth::id(): hay que autenticar a alguien antes.
 *
 * `deComite()` cuelga la tarea de ese comité, sin responsable. Sin él se crea uno en una organización nueva.
 *
 * @extends Factory<TareaComite>
 */
class TareaComiteFactory extends Factory
{
    private ?ComiteEvento $comite = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_comite' => $this->comite?->getKey(),
            'id_estado_tarea' => fn () => self::asegurarEstado(EstadoTarea::PENDIENTE),
            'titulo' => fake()->unique()->words(3, true),
            'descripcion' => null,
            'fecha_limite' => null,
        ];
    }

    public function deComite(ComiteEvento $comite): static
    {
        $copia = clone $this;
        $copia->comite = $comite;

        return $copia;
    }

    /** Elige el estado del catálogo por su id (constantes de EstadoTarea). */
    public function enEstado(int $id): static
    {
        return $this->state(['id_estado_tarea' => fn () => self::asegurarEstado($id)]);
    }

    /**
     * Factory::state() crea una instancia nueva: el comité elegido tiene que viajar con ella.
     *
     * @param  array<string, mixed>  $arguments
     */
    protected function newInstance(array $arguments = []): static
    {
        $nueva = parent::newInstance($arguments);
        $nueva->comite = $this->comite;

        return $nueva;
    }

    /**
     * @param  (callable(array<string, mixed>): array<string, mixed>)|array<string, mixed>  $attributes
     */
    public function create($attributes = [], ?Model $parent = null)
    {
        if ($this->comite === null) {
            $evento = Evento::factory()->deOrganizacion(Organizacion::factory()->create())->create();

            return $this->deComite(ComiteEvento::factory()->deEvento($evento)->create())->create($attributes, $parent);
        }

        $organizacion = Organizacion::findOrFail(Evento::withoutGlobalScopes()->findOrFail($this->comite->id_evento)->id_organizacion);

        return Inquilino::como($organizacion, fn () => parent::create($attributes, $parent));
    }

    public static function asegurarEstado(int $id): int
    {
        if (! EstadoTarea::withTrashed()->whereKey($id)->exists()) {
            (new EstadoTarea)->forceFill(['id_estado_tarea' => $id, 'nombre_estado_tarea' => CatalogosSeeder::CATALOGOS[EstadoTarea::class][$id]])->save();
        }

        return $id;
    }
}
