<?php

namespace App\Http\Requests\Contacto;

/**
 * Las mismas reglas que al crear.
 */
class UpdateContactoRequest extends StoreContactoRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('contacto'));
    }
}
