<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo global de estado de evento. Se siembra como dato maestro.
 */
#[Fillable(['nombre_estado_evento'])]
class EstadoEvento extends ModelBase
{
    /** Ids fijos de la siembra (CatalogosSeeder): la máquina de estados decide por ellos. */
    public const BORRADOR = 1;

    public const ABIERTO = 2;

    public const CERRADO = 3;

    public const FINALIZADO = 4;

    public const CANCELADO = 5;

    /** De acá no se sale: el evento queda de solo lectura (RN-35) y deja de retener su sede y su tipo (RN-36). */
    public const TERMINALES = [self::FINALIZADO, self::CANCELADO];

    protected $table = 'catalogo_estados_evento';

    protected $primaryKey = 'id_estado_evento';

    /**
     * @return HasMany<Evento, $this>
     */
    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class, 'id_estado_evento', 'id_estado_evento');
    }

    /**
     * Tono del badge de este estado, definido en config/convoca.php.
     */
    public function tono(): string
    {
        return config('convoca.tonos.estado_evento.'.$this->getKey(), 'neutral');
    }
}
