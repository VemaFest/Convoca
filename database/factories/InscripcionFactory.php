<?php

namespace Database\Factories;

use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * La auditoría (`created_by`) la asigna ModelBase con Auth::id(): hay que autenticar a alguien antes.
 *
 * `deEvento()` y `deParticipante()` eligen a quién y en qué; lo que falte se crea dentro de la misma organización.
 *
 * @extends Factory<Inscripcion>
 */
class InscripcionFactory extends Factory
{
    private ?Evento $evento = null;

    private ?Participante $participante = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_evento' => $this->evento?->getKey(),
            'id_participante' => fn () => $this->participante?->getKey()
                ?? Participante::factory()->deOrganizacion(Organizacion::findOrFail($this->evento->id_organizacion))->create()->getKey(),
            'id_estado_inscripcion' => fn () => self::asegurarEstado(EstadoInscripcion::PENDIENTE),
            'monto' => 0,
            'codigo_qr' => Str::random(64),
            'fecha_inscripcion' => now()->toDateString(),
        ];
    }

    public function deEvento(Evento $evento): static
    {
        $copia = clone $this;
        $copia->evento = $evento;

        return $copia;
    }

    public function deParticipante(Participante $participante): static
    {
        $copia = clone $this;
        $copia->participante = $participante;

        return $copia;
    }

    /** Elige el estado del catálogo por su id (constantes de EstadoInscripcion). */
    public function enEstado(int $id): static
    {
        return $this->state(['id_estado_inscripcion' => fn () => self::asegurarEstado($id)]);
    }

    /**
     * Factory::state() crea una instancia nueva: lo elegido tiene que viajar con ella.
     *
     * @param  array<string, mixed>  $arguments
     */
    protected function newInstance(array $arguments = []): static
    {
        $nueva = parent::newInstance($arguments);
        $nueva->evento = $this->evento;
        $nueva->participante = $this->participante;

        return $nueva;
    }

    /**
     * @param  (callable(array<string, mixed>): array<string, mixed>)|array<string, mixed>  $attributes
     */
    public function create($attributes = [], ?Model $parent = null)
    {
        if ($this->evento === null) {
            $organizacion = $this->participante === null
                ? Organizacion::factory()->create()
                : Organizacion::findOrFail($this->participante->id_organizacion);

            return $this->deEvento(Evento::factory()->deOrganizacion($organizacion)->create())->create($attributes, $parent);
        }

        $organizacion = Organizacion::findOrFail($this->evento->id_organizacion);

        return Inquilino::como($organizacion, fn () => parent::create($attributes, $parent));
    }

    public static function asegurarEstado(int $id): int
    {
        if (! EstadoInscripcion::withTrashed()->whereKey($id)->exists()) {
            (new EstadoInscripcion)->forceFill(['id_estado_inscripcion' => $id, 'nombre_estado_inscripcion' => CatalogosSeeder::CATALOGOS[EstadoInscripcion::class][$id]])->save();
        }

        return $id;
    }
}
