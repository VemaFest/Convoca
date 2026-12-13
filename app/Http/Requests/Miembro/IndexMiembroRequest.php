<?php

namespace App\Http\Requests\Miembro;

use App\Http\Requests\IndexRequest;
use App\Models\ComiteMiembro;
use Illuminate\Validation\Rule;

class IndexMiembroRequest extends IndexRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', ComiteMiembro::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'rol' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{q: ?string, rol: ?string}
     */
    public function filtros(): array
    {
        return ['q' => $this->validated('q'), 'rol' => $this->validated('rol')];
    }
}
