<?php

namespace App\Http\Requests\Contacto;

use App\Http\Requests\IndexRequest;
use App\Models\ContactoEmergencia;
use Illuminate\Validation\Rule;

class IndexContactoRequest extends IndexRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', ContactoEmergencia::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{q: ?string, desde: ?string, hasta: ?string}
     */
    public function filtros(): array
    {
        return [
            'q' => $this->validated('q'),
            'desde' => $this->validated('desde'),
            'hasta' => $this->validated('hasta'),
        ];
    }
}
