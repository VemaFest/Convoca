<?php

namespace App\Http\Requests\Comite;

use App\Http\Requests\IndexRequest;
use App\Models\ComiteEvento;
use Illuminate\Validation\Rule;

class IndexAvanceRequest extends IndexRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', ComiteEvento::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'vencidas' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{q: ?string, vencidas: bool}
     */
    public function filtros(): array
    {
        return ['q' => $this->validated('q'), 'vencidas' => $this->boolean('vencidas')];
    }
}
