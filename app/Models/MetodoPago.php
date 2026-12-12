<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

/**
 * Catálogo global de método de pago. Se siembra como dato maestro.
 */
#[Fillable(['nombre_metodo_pago'])]
class MetodoPago extends ModelBase
{
    protected $table = 'catalogo_metodos_pago';

    protected $primaryKey = 'id_metodo_pago';
}
