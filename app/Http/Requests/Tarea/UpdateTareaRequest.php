<?php

namespace App\Http\Requests\Tarea;

use App\Models\ComiteEvento;

/**
 * Las mismas reglas que al crear, con el comité de la tarea.
 */
class UpdateTareaRequest extends StoreTareaRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('tarea'));
    }

    protected function comite(): ComiteEvento
    {
        return $this->route('tarea')->comite;
    }
}
