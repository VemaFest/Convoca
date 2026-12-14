<?php

namespace App\Http\Requests\Gafete;

use App\Models\Inscripcion;
use App\Queries\GafeteQuery;
use Illuminate\Validation\Rule;

/** El lote de gafetes de un evento: cuáles (RF-M7-04), en qué formato (RF-M7-08) y qué parte. */
class GenerarGafetesRequest extends FormatoGafeteRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('generarGafetes', Inscripcion::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return parent::rules() + [
            'filtro' => ['nullable', Rule::in(array_keys(GafeteQuery::FILTROS))],
            'parte' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function filtro(): string
    {
        return $this->validated('filtro') ?? 'confirmadas';
    }

    public function parte(): int
    {
        return (int) ($this->validated('parte') ?? 1);
    }
}
