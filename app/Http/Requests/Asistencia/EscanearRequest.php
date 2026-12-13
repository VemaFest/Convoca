<?php

namespace App\Http\Requests\Asistencia;

use App\Models\AsistenciaEvento;
use Illuminate\Foundation\Http\FormRequest;

/**
 * El código escaneado o escrito. Que exista y sirva no es validación del formulario: es el resultado de la lectura.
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
        return ['codigo_qr' => ['required', 'string', 'max:64']];
    }
}
