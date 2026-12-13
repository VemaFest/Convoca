<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

/**
 * Catálogo global de rol de comité. Se siembra como dato maestro.
 */
#[Fillable(['nombre_rol_comite'])]
class RolComite extends ModelBase
{
    /** Ids fijos de la siembra (CatalogosSeeder). */
    public const COORDINADOR = 1;

    public const MIEMBRO = 2;

    protected $table = 'catalogo_roles_comite';

    protected $primaryKey = 'id_rol_comite';
}
