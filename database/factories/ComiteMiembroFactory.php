<?php

namespace Database\Factories;

use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\RolComite;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * La auditoría (`created_by`) la asigna ModelBase con Auth::id(): hay que autenticar a alguien antes.
 *
 * `deComite()` suma el miembro a ese comité y `deParticipante()` elige la persona; sin ellos se crean, los dos de
 * la misma organización.
 *
 * @extends Factory<ComiteMiembro>
 */
class ComiteMiembroFactory extends Factory
{
    private ?ComiteEvento $comite = null;

    private ?Participante $participante = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_comite' => $this->comite?->getKey(),
            'id_participante' => fn () => $this->participante?->getKey()
                ?? Participante::factory()->deOrganizacion($this->organizacion())->create()->getKey(),
            'id_rol_comite' => fn () => self::asegurarRol(RolComite::MIEMBRO),
        ];
    }

    public function deComite(ComiteEvento $comite): static
    {
        $copia = clone $this;
        $copia->comite = $comite;

        return $copia;
    }

    public function deParticipante(Participante $participante): static
    {
        $copia = clone $this;
        $copia->participante = $participante;

        return $copia;
    }

    public function coordinador(): static
    {
        return $this->state(['id_rol_comite' => fn () => self::asegurarRol(RolComite::COORDINADOR)]);
    }

    /**
     * Factory::state() crea una instancia nueva: lo elegido tiene que viajar con ella.
     *
     * @param  array<string, mixed>  $arguments
     */
    protected function newInstance(array $arguments = []): static
    {
        $nueva = parent::newInstance($arguments);
        $nueva->comite = $this->comite;
        $nueva->participante = $this->participante;

        return $nueva;
    }

    /**
     * @param  (callable(array<string, mixed>): array<string, mixed>)|array<string, mixed>  $attributes
     */
    public function create($attributes = [], ?Model $parent = null)
    {
        if ($this->comite === null) {
            $evento = Evento::factory()->deOrganizacion($this->participante === null
                ? Organizacion::factory()->create()
                : Organizacion::findOrFail($this->participante->id_organizacion))->create();

            return $this->deComite(ComiteEvento::factory()->deEvento($evento)->create())->create($attributes, $parent);
        }

        return Inquilino::como($this->organizacion(), fn () => parent::create($attributes, $parent));
    }

    /** La del evento del comité. */
    private function organizacion(): Organizacion
    {
        return Organizacion::findOrFail(Evento::withoutGlobalScopes()->findOrFail($this->comite->id_evento)->id_organizacion);
    }

    public static function asegurarRol(int $id): int
    {
        if (! RolComite::withTrashed()->whereKey($id)->exists()) {
            (new RolComite)->forceFill(['id_rol_comite' => $id, 'nombre_rol_comite' => CatalogosSeeder::CATALOGOS[RolComite::class][$id]])->save();
        }

        return $id;
    }
}
