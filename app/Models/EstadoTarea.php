<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

/**
 * Catálogo global de estado de tarea. Se siembra como dato maestro.
 */
#[Fillable(['nombre_estado_tarea'])]
class EstadoTarea extends ModelBase
{
    /** Ids fijos de la siembra (CatalogosSeeder): la máquina de estados decide por ellos. */
    public const PENDIENTE = 1;

    public const EN_PROCESO = 2;

    public const COMPLETADA = 3;

    public const CANCELADA = 4;

    /** Ya no quedan por hacer: no vencen. */
    public const CERRADOS = [self::COMPLETADA, self::CANCELADA];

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
