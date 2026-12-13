<?php

namespace App\Http\Requests\Tarea;

use App\Models\EstadoTarea;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CambiarEstadoTareaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('cambiarEstado', $this->route('tarea'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'id_estado_tarea' => ['required', 'integer', Rule::in(array_keys(CatalogosSeeder::CATALOGOS[EstadoTarea::class]))],
        ];
    }

    /**
     * El participante que actúa sobre una tarea suya, o null si quien actúa gestiona el comité.
     */
    public function soloResponsable(): ?int
    {
        return $this->user()->can('update', $this->route('tarea')) ? null : (int) $this->user()->id_participante;
    }
}
