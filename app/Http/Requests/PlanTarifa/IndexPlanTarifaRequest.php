<?php

namespace App\Http\Requests\PlanTarifa;

use App\Http\Requests\IndexRequest;
use App\Models\PlanTarifa;
use Illuminate\Validation\Rule;

class IndexPlanTarifaRequest extends IndexRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', PlanTarifa::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'con_precio' => ['nullable', Rule::in(['0', '1'])],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{q: ?string, con_precio: ?string}
     */
    public function filtros(): array
    {
        return [
            'q' => $this->validated('q'),
            'con_precio' => $this->validated('con_precio'),
        ];
    }
}
