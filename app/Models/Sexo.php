<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo global de sexo. Se siembra como dato maestro.
 */
#[Fillable(['nombre_sexo'])]
class Sexo extends ModelBase
{
    protected $table = 'catalogo_sexo';

    protected $primaryKey = 'id_sexo';

    /**
     * @return HasMany<Participante, $this>
     */
    public function participantes(): HasMany
    {
        return $this->hasMany(Participante::class, 'id_sexo', 'id_sexo');
    }
}
