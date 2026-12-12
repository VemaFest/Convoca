<?php

namespace Database\Factories;

use App\Models\ModalidadCobro;
use App\Models\Plan;
use App\Models\PlanTarifa;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * La auditoría (`created_by`) la asigna ModelBase con Auth::id(): hay que
 * autenticar a alguien antes de crear una tarifa. Lo mismo vale para la
 * modalidad que se crea bajo demanda, que también pasa por ModelBase. Para una
 * prueba de 401 sin sesión, se crea con un actor en memoria (Auth::setUser) y
 * después se suelta el guardia (Auth::forgetGuards).
 *
 * La suite no siembra los catálogos. La modalidad nunca se inventa: se toma la
 * del catálogo real por su id fijo y, si no existe, se crea con el mismo id y
 * nombre de la siembra (CatalogosSeeder::CATALOGOS), para que las pruebas
 * corran contra un catálogo idéntico al de producción.
 *
 * @extends Factory<PlanTarifa>
 */
class PlanTarifaFactory extends Factory
{
    /** Modalidad por omisión: Mensual, la primera que lleva precio de verdad. */
    private const MODALIDAD_POR_OMISION = 2;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_plan' => Plan::factory(),
            'id_modalidad' => fn () => self::asegurarModalidad(self::MODALIDAD_POR_OMISION),
            'precio' => fake()->randomFloat(2, 1, 500),
        ];
    }

    /**
     * Elige la modalidad del catálogo real por su id (1 Gratuito, 2 Mensual,
     * 3 Anual, 4 Por evento).
     */
    public function modalidad(int $id): static
    {
        return $this->state(fn () => ['id_modalidad' => self::asegurarModalidad($id)]);
    }

    /** Precio «por definir»: NULL, que no es lo mismo que gratis. */
    public function sinPrecio(): static
    {
        return $this->state(['precio' => null]);
    }

    /** Gratis: precio 0, que no es lo mismo que «por definir». */
    public function gratuita(): static
    {
        return $this->state(['precio' => 0]);
    }

    /**
     * Devuelve el id de la modalidad, creándola con los valores de la siembra si
     * no existe. Idempotente dentro de una misma prueba.
     */
    private static function asegurarModalidad(int $id): int
    {
        $nombre = CatalogosSeeder::CATALOGOS[ModalidadCobro::class][$id]
            ?? throw new \InvalidArgumentException("No existe la modalidad $id en el catálogo.");

        if (! ModalidadCobro::withTrashed()->whereKey($id)->exists()) {
            (new ModalidadCobro)->forceFill(['id_modalidad' => $id, 'nombre_modalidad' => $nombre])->save();
        }

        return $id;
    }
}
