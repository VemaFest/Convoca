<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo global de estado de inscripción. Se siembra como dato maestro.
 */
#[Fillable(['nombre_estado_inscripcion'])]
class EstadoInscripcion extends ModelBase
{
    /** Ids fijos de la siembra (CatalogosSeeder): la máquina de estados decide por ellos. */
    public const PENDIENTE = 1;

    public const CONFIRMADA = 2;

    public const LISTA_ESPERA = 3;

    public const CANCELADA = 4;

    protected $table = 'catalogo_estados_inscripcion';

    protected $primaryKey = 'id_estado_inscripcion';

    /**
     * Tono del badge de este estado, definido en config/convoca.php.
     */
    public function tono(): string
    {
        return config('convoca.tonos.estado_inscripcion.'.$this->getKey(), 'neutral');
    }

    /**
     * Las inscripciones de la organización en este estado.
     *
     * @return HasMany<Inscripcion, $this>
     */
    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class, 'id_estado_inscripcion', 'id_estado_inscripcion');
    }
}
