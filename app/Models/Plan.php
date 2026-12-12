<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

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
