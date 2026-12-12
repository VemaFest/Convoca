<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Plan de servicio. Catálogo global: no pertenece a ninguna organización y solo
 * lo administra el Superadministrador. Un límite nulo significa «sin límite».
 */
#[Fillable(['nombre_plan', 'max_eventos', 'max_participantes', 'incluye_gafetes', 'incluye_informes'])]
class Plan extends ModelBase
{
    use HasFactory;

    protected $table = 'planes';

    protected $primaryKey = 'id_plan';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_eventos' => 'integer',
            'max_participantes' => 'integer',
            'incluye_gafetes' => 'boolean',
            'incluye_informes' => 'boolean',
        ];
    }

    /**
     * Tarifas del plan, una por modalidad de cobro. Se alcanzan siempre a través
     * del plan: no hay listado global. Las borradas no se incluyen.
     *
     * @return HasMany<PlanTarifa, $this>
     */
    public function tarifas(): HasMany
    {
        return $this->hasMany(PlanTarifa::class, 'id_plan', 'id_plan');
    }

    /**
     * Organizaciones que tienen este plan, en cualquier modalidad.
     *
     * @return HasMany<Organizacion, $this>
     */
    public function organizaciones(): HasMany
    {
        return $this->hasMany(Organizacion::class, 'id_plan', 'id_plan');
    }

    /**
     * Nombres de lo que el plan incluye, en el orden en que se muestran.
     *
     * @return array<int, string>
     */
    public function inclusiones(): array
    {
        return array_values(array_filter([
            $this->incluye_gafetes ? 'Gafetes' : null,
            $this->incluye_informes ? 'Informes' : null,
        ]));
    }
}
