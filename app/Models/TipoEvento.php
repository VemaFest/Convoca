<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tipo de evento de una organización (retiro, capacitación, convención…).
 *
 * Tiene `id_organizacion` propio, así que es de las entidades con dueño: el
 * Global Scope de organización se le aplica en el commit siguiente. La
 * organización NO es asignable en masa: la fija el servicio a partir del
 * inquilino (o de la organización de destino, si quien crea es el
 * Superadministrador), nunca la petición.
 */
#[Fillable(['nombre_tipo_evento'])]
class TipoEvento extends ModelBase
{
    use HasFactory;

    protected $table = 'catalogo_tipos_evento';

    protected $primaryKey = 'id_tipo_evento';

    /**
     * @return BelongsTo<Organizacion, $this>
     */
    public function organizacion(): BelongsTo
    {
        return $this->belongsTo(Organizacion::class, 'id_organizacion', 'id_organizacion')->withTrashed();
    }
}
