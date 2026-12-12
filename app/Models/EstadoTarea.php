<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

/**
 * Catálogo global de estado de tarea. Se siembra como dato maestro.
 */
#[Fillable(['nombre_estado_tarea'])]
class EstadoTarea extends ModelBase
{
    protected $table = 'catalogo_estados_tarea';

    protected $primaryKey = 'id_estado_tarea';

    /**
     * Tono del badge de este estado, definido en config/convoca.php.
     */
    public function tono(): string
    {
        return config('convoca.tonos.estado_tarea.'.$this->getKey(), 'neutral');
    }
}
