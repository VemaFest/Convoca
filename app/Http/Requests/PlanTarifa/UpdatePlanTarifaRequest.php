<?php

namespace App\Http\Requests\PlanTarifa;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePlanTarifaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('tarifa'));
    }

    /**
     * Solo el precio se edita: el plan y la modalidad son la identidad de la
     * tarifa, y una organización puede estar apuntando a esa pareja.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'precio' => ['nullable', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'precio.min' => 'El precio no puede ser negativo; dejalo vacío si todavía no está definido.',
            'precio.decimal' => 'El precio admite hasta 2 decimales.',
        ];
    }
}
