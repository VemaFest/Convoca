<?php

namespace App\Http\Requests\Participante;

use App\Models\Participante;
use Illuminate\Foundation\Http\FormRequest;

class ImportarParticipantesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('importar', Participante::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['archivo' => ['required', 'file', 'extensions:csv,txt,xlsx', 'max:2048']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['archivo.extensions' => 'El archivo tiene que ser .csv o .xlsx.'];
    }
}
