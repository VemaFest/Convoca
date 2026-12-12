<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo global de modalidad de cobro. Se siembra como dato maestro.
 */
#[Fillable(['nombre_modalidad'])]
class ModalidadCobro extends ModelBase
{
    protected $table = 'catalogo_modalidades_cobro';

    protected $primaryKey = 'id_modalidad';

    /**
     * @return HasMany<Organizacion, $this>
     */
    public function organizaciones(): HasMany
    {
        return $this->hasMany(Organizacion::class, 'id_modalidad', 'id_modalidad');
    }

    /**
     * @return HasMany<PlanTarifa, $this>
     */
    public function tarifas(): HasMany
    {
        return $this->hasMany(PlanTarifa::class, 'id_modalidad', 'id_modalidad');
    }
}
