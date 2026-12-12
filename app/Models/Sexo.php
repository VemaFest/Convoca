<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

/**
 * Catálogo global de sexo. Se siembra como dato maestro.
 */
#[Fillable(['nombre_sexo'])]
class Sexo extends ModelBase
{
    protected $table = 'catalogo_sexo';

    protected $primaryKey = 'id_sexo';
}
