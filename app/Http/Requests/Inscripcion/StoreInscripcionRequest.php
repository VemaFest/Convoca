<?php

namespace App\Http\Requests\Inscripcion;

use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Participante;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * El evento sale de la URL en la web y del cuerpo en la API (`POST /inscripciones`). No lleva el monto (se copia del evento, RN-06) ni el estado.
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
        $evento = $this->route('evento') !== null ? [] : [
            'id_evento' => ['bail', 'required', 'integer', function (string $atributo, mixed $valor, Closure $fallar): void {
                if (! Evento::query()->whereKey($valor)->exists()) {
                    $fallar('Elegí un evento de tu organización.');
                }
            }],
        ];

        return $evento + [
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
