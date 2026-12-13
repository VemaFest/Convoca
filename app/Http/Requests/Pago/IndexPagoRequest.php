<?php

namespace App\Http\Requests\Pago;

use App\Http\Requests\IndexRequest;
use App\Models\Pago;
use Illuminate\Validation\Rule;

class IndexPagoRequest extends IndexRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Pago::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:80'],
            'metodo' => ['nullable', 'integer', 'min:1'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{q: ?string, metodo: ?string, desde: ?string, hasta: ?string}
     */
    public function filtros(): array
    {
        return [
            'q' => $this->validated('q'),
            'metodo' => $this->validated('metodo'),
            'desde' => $this->validated('desde'),
            'hasta' => $this->validated('hasta'),
        ];
    }
}
