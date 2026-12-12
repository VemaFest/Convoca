<?php

namespace App\Http\Requests\TipoEvento;

/**
 * Edición: las mismas reglas que la creación, sin chocar con el propio registro.
 */
class UpdateTipoEventoRequest extends StoreTipoEventoRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('tipo_evento'));
    }
}
