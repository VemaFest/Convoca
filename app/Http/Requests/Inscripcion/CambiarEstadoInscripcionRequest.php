<?php

namespace App\Http\Requests\Inscripcion;

use App\Models\EstadoInscripcion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CambiarEstadoInscripcionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('cambiarEstado', $this->route('inscripcion'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['estado' => ['required', 'integer', Rule::in([
            EstadoInscripcion::PENDIENTE, EstadoInscripcion::CONFIRMADA, EstadoInscripcion::LISTA_ESPERA, EstadoInscripcion::CANCELADA,
        ])]];
    }
}
