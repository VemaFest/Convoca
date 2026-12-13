<?php

namespace App\Http\Requests\Inscripcion;

use App\Models\Inscripcion;
use App\Models\Participante;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * No lleva el evento (sale de la URL) ni el monto (se copia del evento, RN-06) ni el estado.
 */
class StoreInscripcionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Inscripcion::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // RF-M3-09: el Global Scope deja fuera a los de otra organización y a los de la papelera.
            'id_participante' => ['bail', 'required', 'integer', function (string $atributo, mixed $valor, Closure $fallar): void {
                if (! Participante::query()->whereKey($valor)->exists()) {
                    $fallar('Elegí un participante de tu organización.');
                }
            }],
            'fecha_inscripcion' => ['nullable', 'date_format:Y-m-d'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ];
    }
}
