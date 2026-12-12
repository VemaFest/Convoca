<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

/**
 * Catálogo global de estado de evento. Se siembra como dato maestro.
 */
#[Fillable(['nombre_estado_evento'])]
class EstadoEvento extends ModelBase
{
    protected $table = 'catalogo_estados_evento';

    protected $primaryKey = 'id_estado_evento';

    /**
     * Tono del badge de este estado, definido en config/convoca.php.
     */
    public function tono(): string
    {
        return config('convoca.tonos.estado_evento.'.$this->getKey(), 'neutral');
    }
}
