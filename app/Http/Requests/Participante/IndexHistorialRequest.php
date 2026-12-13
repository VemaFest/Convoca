<?php

namespace App\Http\Requests\Participante;

use App\Http\Requests\IndexRequest;
use Illuminate\Validation\Rule;

class IndexHistorialRequest extends IndexRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('verHistorial', $this->route('participante'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{q: ?string, estado: ?string}
     */
    public function filtros(): array
    {
        return ['q' => $this->validated('q'), 'estado' => $this->validated('estado')];
    }
}
