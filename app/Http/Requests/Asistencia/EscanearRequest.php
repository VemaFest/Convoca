<?php

namespace App\Http\Requests\Asistencia;

use App\Models\AsistenciaEvento;
use Illuminate\Foundation\Http\FormRequest;

/**
 * El código escaneado o escrito, o la inscripción elegida al buscar por nombre (RF-M4-11). Que exista y sirva no es validación del formulario: es el resultado de la lectura.
 */
class EscanearRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', AsistenciaEvento::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'codigo_qr' => ['required_without:id_inscripcion', 'string', 'max:64'],
            'id_inscripcion' => ['nullable', 'integer'],
            // Solo la API: el evento en cuya puerta se está. La web lo toma de la dirección.
            'id_evento' => ['nullable', 'integer'],
        ];
    }
}
