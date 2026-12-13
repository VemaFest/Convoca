<?php

namespace App\Http\Requests\Participante;

/**
 * Las mismas reglas que al crear; la unicidad ignora al propio participante.
 */
class UpdateParticipanteRequest extends StoreParticipanteRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('participante'));
    }
}
