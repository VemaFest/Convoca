<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAOrganizacion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tipo de evento de una organización (retiro, capacitación, convención…).
 *
 * Tiene `id_organizacion` propio, así que es de las entidades con dueño: lleva el
 * Global Scope de organización. La organización NO es asignable en masa: la fija
 * el trait al crear, a partir del inquilino, nunca la petición.
 */
#[Fillable(['nombre_tipo_evento'])]
class TipoEvento extends ModelBase
{
    use HasFactory, PerteneceAOrganizacion;

    protected $table = 'catalogo_tipos_evento';

    protected $primaryKey = 'id_tipo_evento';

    /**
     * @return BelongsTo<Organizacion, $this>
     */
    public function organizacion(): BelongsTo
    {
        return $this->belongsTo(Organizacion::class, 'id_organizacion', 'id_organizacion')->withTrashed();
    }

    /**
     * @return HasMany<Evento, $this>
     */
    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class, 'id_tipo_evento', 'id_tipo_evento');
    }
}
