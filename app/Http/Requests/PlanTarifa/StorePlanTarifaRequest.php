<?php

namespace App\Http\Requests\PlanTarifa;

use App\Models\PlanTarifa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlanTarifaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', PlanTarifa::class);
    }

    /**
     * El plan sale de la ruta, nunca del cuerpo. Un precio vacío es «por definir».
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'id_modalidad' => ['required', 'integer', Rule::exists('catalogo_modalidades_cobro', 'id_modalidad')->whereNull('deleted_at')],
            'precio' => ['nullable', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_modalidad.required' => 'Elegí una modalidad de cobro.',
            'id_modalidad.exists' => 'Esa modalidad de cobro no existe.',
            'precio.min' => 'El precio no puede ser negativo; dejalo vacío si todavía no está definido.',
            'precio.decimal' => 'El precio admite hasta 2 decimales.',
        ];
    }
}
