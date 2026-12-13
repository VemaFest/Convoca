<?php

namespace App\Http\Requests\Tarea;

use App\Http\Requests\IndexRequest;
use App\Models\TareaComite;
use Illuminate\Validation\Rule;

class IndexTareaRequest extends IndexRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', TareaComite::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{q: ?string}
     */
    public function filtros(): array
    {
        return ['q' => $this->validated('q')];
    }
}
