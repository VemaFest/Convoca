<?php

namespace App\Http\Requests\Plan;

use App\Http\Requests\IndexRequest;
use App\Models\Plan;
use Illuminate\Validation\Rule;

class IndexPlanRequest extends IndexRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Plan::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'incluye_gafetes' => ['nullable', Rule::in(['0', '1'])],
            'incluye_informes' => ['nullable', Rule::in(['0', '1'])],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Filtros que entiende PlanQuery, sin los de paginación.
     *
     * @return array{q: ?string, incluye_gafetes: ?string, incluye_informes: ?string}
     */
    public function filtros(): array
    {
        return [
            'q' => $this->validated('q'),
            'incluye_gafetes' => $this->validated('incluye_gafetes'),
            'incluye_informes' => $this->validated('incluye_informes'),
        ];
    }
}
