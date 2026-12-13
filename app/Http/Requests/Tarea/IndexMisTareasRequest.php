<?php

namespace App\Http\Requests\Tarea;

use App\Models\TareaComite;

/**
 * Los mismos filtros que el tablero del comité, sobre las tareas propias.
 */
class IndexMisTareasRequest extends IndexTareaRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewOwn', TareaComite::class);
    }
}
