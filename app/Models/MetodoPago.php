<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

/**
 * Catálogo global de método de pago. Se siembra como dato maestro.
 */
#[Fillable(['nombre_metodo_pago'])]
class MetodoPago extends ModelBase
{
    /** Id fijo de la siembra: es el método por omisión (igual que en la base). */
    public const EFECTIVO = 1;

    protected $table = 'catalogo_metodos_pago';

    protected $primaryKey = 'id_metodo_pago';
}
