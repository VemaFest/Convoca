<?php

namespace App\Http\Requests\Inscripcion;

use Illuminate\Foundation\Http\FormRequest;

/**
 * RF-M3-04: exonerar exige la observación que lo justifica. El monto no se envía: pasa a cero.
 */
class ExonerarInscripcionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('exonerar', $this->route('inscripcion'));
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['observaciones' => ['required', 'string', 'max:255']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['observaciones.required' => 'Escribí por qué se exonera.'];
    }
}
