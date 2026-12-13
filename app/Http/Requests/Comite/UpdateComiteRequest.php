<?php

namespace App\Http\Requests\Comite;

/**
 * Las mismas reglas que al crear, sin chocar con el propio registro.
 */
class UpdateComiteRequest extends StoreComiteRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('comite'));
    }
}
