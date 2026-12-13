<?php

namespace App\Http\Requests\Sede;

/**
 * Edición: las mismas reglas que la creación, sin chocar con el propio registro.
 */
class UpdateSedeRequest extends StoreSedeRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('sede'));
    }
}
