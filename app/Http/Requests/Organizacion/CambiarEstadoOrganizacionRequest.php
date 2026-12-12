<?php

namespace App\Http\Requests\Organizacion;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CambiarEstadoOrganizacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('cambiarEstado', $this->route('organizacion'));
    }

    /**
     * El estado tiene que venir explícito: una casilla ausente no puede
     * interpretarse como «suspender» por accidente.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'activa' => ['required', Rule::in([0, 1, '0', '1', true, false])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'activa.required' => 'Indicá si la organización queda activa o suspendida.',
            'activa.in' => 'El estado debe ser activa o suspendida.',
        ];
    }
}
