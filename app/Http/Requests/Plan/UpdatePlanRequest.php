<?php

namespace App\Http\Requests\Plan;

use App\Models\Plan;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePlanRequest extends FormRequest
{
    /** Máximo de una columna INT con signo. */
    private const LIMITE_MAXIMO = 2147483647;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('plan'));
    }

    /**
     * Una casilla sin marcar no viaja en la petición. Sin esto, desmarcar «Gafetes»
     * dejaría el `true` anterior: en la edición el valor existente se queda pegado.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'incluye_gafetes' => $this->boolean('incluye_gafetes'),
            'incluye_informes' => $this->boolean('incluye_informes'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nombre_plan' => ['required', 'string', 'max:60', $this->nombreDisponible(...)],
            'max_eventos' => ['nullable', 'integer', 'min:1', 'max:'.self::LIMITE_MAXIMO],
            'max_participantes' => ['nullable', 'integer', 'min:1', 'max:'.self::LIMITE_MAXIMO],
            'incluye_gafetes' => ['boolean'],
            'incluye_informes' => ['boolean'],
        ];
    }

    /**
     * Igual que al crear, pero sin contar el propio plan: conservar o recapitalizar
     * el nombre no es un duplicado.
     */
    private function nombreDisponible(string $atributo, mixed $valor, Closure $fallar): void
    {
        $existente = Plan::withTrashed()
            ->where('nombre_plan', $valor)
            ->whereKeyNot($this->route('plan')->getKey())
            ->first();

        if ($existente === null) {
            return;
        }

        $fallar($existente->trashed()
            ? 'Ya existe un plan con ese nombre en la papelera; restauralo en vez de renombrar este.'
            : 'Ya existe un plan con ese nombre.');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre_plan.required' => 'El nombre del plan es obligatorio.',
            'nombre_plan.max' => 'El nombre no puede pasar de 60 caracteres.',
            'max_eventos.integer' => 'El máximo de eventos debe ser un número entero.',
            'max_eventos.min' => 'El máximo de eventos debe ser al menos 1; dejalo vacío para no poner límite.',
            'max_eventos.max' => 'El máximo de eventos es demasiado grande.',
            'max_participantes.integer' => 'El máximo de participantes debe ser un número entero.',
            'max_participantes.min' => 'El máximo de participantes debe ser al menos 1; dejalo vacío para no poner límite.',
            'max_participantes.max' => 'El máximo de participantes es demasiado grande.',
        ];
    }
}
