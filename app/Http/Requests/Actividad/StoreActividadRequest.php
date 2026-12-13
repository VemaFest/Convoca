<?php

namespace App\Http\Requests\Actividad;

use App\Models\ActividadEvento;
use Illuminate\Foundation\Http\FormRequest;

/**
 * No lleva `id_evento`: sale de la URL. Una actividad fuera de las fechas del evento se acepta y se advierte
 * (RF-M1-12), así que acá no se valida contra ellas.
 */
class StoreActividadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', ActividadEvento::class);
    }

    /**
     * `datetime-local` manda «2027-03-10T08:00»; se acepta también con espacio, que es como lo manda la API.
     */
    protected function prepareForValidation(): void
    {
        foreach (['fecha_hora_inicio', 'fecha_hora_fin'] as $campo) {
            if (is_string($this->input($campo))) {
                $this->merge([$campo => str_replace('T', ' ', $this->input($campo))]);
            }
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:150'],
            'expositor' => ['nullable', 'string', 'max:150'],
            'lugar' => ['nullable', 'string', 'max:100'],
            'fecha_hora_inicio' => ['bail', 'required', 'date_format:Y-m-d H:i'],
            'fecha_hora_fin' => ['bail', 'required', 'date_format:Y-m-d H:i', 'after_or_equal:fecha_hora_inicio'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['fecha_hora_fin.after_or_equal' => 'La actividad no puede terminar antes de empezar.'];
    }
}
