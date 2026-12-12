<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

/**
 * Catálogo global de estado de inscripción. Se siembra como dato maestro.
 */
#[Fillable(['nombre_estado_inscripcion'])]
class EstadoInscripcion extends ModelBase
{
    protected $table = 'catalogo_estados_inscripcion';

    protected $primaryKey = 'id_estado_inscripcion';

    /**
     * Tono del badge de este estado, definido en config/convoca.php.
     */
    public function tono(): string
    {
        return config('convoca.tonos.estado_inscripcion.'.$this->getKey(), 'neutral');
    }
}
