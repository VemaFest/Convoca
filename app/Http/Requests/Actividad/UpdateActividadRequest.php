<?php

namespace App\Http\Requests\Actividad;

/**
 * Las mismas reglas que al crear.
 */
class UpdateActividadRequest extends StoreActividadRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('actividad'));
    }
}
