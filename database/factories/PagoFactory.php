<?php

namespace Database\Factories;

use App\Models\Inscripcion;
use App\Models\MetodoPago;
use App\Models\Pago;
use App\Models\Participante;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * La auditoría (`created_by`) la asigna ModelBase con Auth::id(): hay que autenticar a alguien antes.
 *
 * `deInscripcion()` cuelga el pago de esa inscripción. Sin ella se crea una nueva.
 *
 * @extends Factory<Pago>
 */
class PagoFactory extends Factory
{
    private ?Inscripcion $inscripcion = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_inscripcion' => $this->inscripcion?->getKey(),
            'id_metodo_pago' => fn () => self::asegurarMetodo(MetodoPago::EFECTIVO),
            'monto' => 100,
            'fecha_pago' => now()->toDateString(),
        ];
    }

    public function deInscripcion(Inscripcion $inscripcion): static
    {
        $copia = clone $this;
        $copia->inscripcion = $inscripcion;

        return $copia;
    }

    /**
     * Factory::state() crea una instancia nueva: la inscripción elegida tiene que viajar con ella.
     *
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

    public static function asegurarMetodo(int $id): int
    {
        if (! MetodoPago::withTrashed()->whereKey($id)->exists()) {
            (new MetodoPago)->forceFill(['id_metodo_pago' => $id, 'nombre_metodo_pago' => CatalogosSeeder::CATALOGOS[MetodoPago::class][$id]])->save();
        }

        return $id;
    }
}
