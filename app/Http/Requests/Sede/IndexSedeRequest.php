<?php

namespace App\Http\Requests\Sede;

use App\Http\Requests\IndexRequest;
use App\Models\Sede;
use Illuminate\Validation\Rule;

class IndexSedeRequest extends IndexRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Sede::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'coordenadas' => ['nullable', Rule::in(['0', '1'])],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{q: ?string, coordenadas: ?string, desde: ?string, hasta: ?string}
     */
    public function filtros(): array
    {
        return [
            'q' => $this->validated('q'),
            'coordenadas' => $this->validated('coordenadas'),
            'desde' => $this->validated('desde'),
            'hasta' => $this->validated('hasta'),
        ];
    }
}
