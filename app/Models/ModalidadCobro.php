<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

/**
 * Catálogo global de modalidad de cobro. Se siembra como dato maestro.
 */
#[Fillable(['nombre_modalidad'])]
class ModalidadCobro extends ModelBase
{
    protected $table = 'catalogo_modalidades_cobro';

    protected $primaryKey = 'id_modalidad';
}
