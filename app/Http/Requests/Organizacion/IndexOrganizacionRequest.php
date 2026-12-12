<?php

namespace App\Http\Requests\Organizacion;

use App\Http\Requests\IndexRequest;
use App\Models\Organizacion;
use Illuminate\Validation\Rule;

class IndexOrganizacionRequest extends IndexRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Organizacion::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'id_plan' => ['nullable', 'integer', 'min:1'],
            'activa' => ['nullable', Rule::in(['0', '1'])],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Filtros que entiende OrganizacionQuery, sin los de paginación.
     *
     * @return array{q: ?string, id_plan: ?string, activa: ?string}
     */
    public function filtros(): array
    {
        return [
            'q' => $this->validated('q'),
            'id_plan' => $this->validated('id_plan'),
            'activa' => $this->validated('activa'),
        ];
    }
}
