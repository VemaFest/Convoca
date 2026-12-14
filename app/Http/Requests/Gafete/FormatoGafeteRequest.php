<?php

namespace App\Http\Requests\Gafete;

use App\Services\GafetePdfService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** El formato del gafete (RF-M7-08). Quién puede pedirlo lo dice la policy de la inscripción, en el controlador. */
class FormatoGafeteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['formato' => ['nullable', Rule::in(array_keys(GafetePdfService::FORMATOS))]];
    }

    public function formato(): string
    {
        return $this->validated('formato') ?? 'credencial';
    }
}
