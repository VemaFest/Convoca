<?php

namespace Database\Factories;

use App\Models\AsistenciaEvento;
use App\Models\Inscripcion;
use App\Models\Participante;
use App\Support\Inquilino;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * La auditoría (`created_by`) la asigna ModelBase con Auth::id(): hay que autenticar a alguien antes. Esa persona
 * es también quien registra la entrada.
 *
 * @extends Factory<AsistenciaEvento>
 */
class AsistenciaEventoFactory extends Factory
{
    private ?Inscripcion $inscripcion = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_inscripcion' => $this->inscripcion?->getKey(),
            'fecha_hora_entrada' => now(),
            'id_registrador' => fn () => Auth::id(),
        ];
    }

    public function deInscripcion(Inscripcion $inscripcion): static
    {
        $copia = clone $this;
        $copia->inscripcion = $inscripcion;

        return $copia;
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    protected function newInstance(array $arguments = []): static
    {
        $nueva = parent::newInstance($arguments);
        $nueva->inscripcion = $this->inscripcion;

        return $nueva;
    }

    /**
     * @param  (callable(array<string, mixed>): array<string, mixed>)|array<string, mixed>  $attributes
     */
    public function create($attributes = [], ?Model $parent = null)
    {
        if ($this->inscripcion === null) {
            return $this->deInscripcion(Inscripcion::factory()->create())->create($attributes, $parent);
        }

        $organizacion = Participante::withTrashed()->getQuery()->where('id_participante', $this->inscripcion->id_participante)->value('id_organizacion');

        return Inquilino::como($organizacion, fn () => parent::create($attributes, $parent));
    }
}
