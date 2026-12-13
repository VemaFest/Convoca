<?php

namespace App\Http\Requests\Evento;

use App\Http\Requests\IndexRequest;
use App\Models\Evento;
use Illuminate\Validation\Rule;

class IndexEventoRequest extends IndexRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Evento::class);
    }

    /**
     * `tipo` no se comprueba contra el catálogo: el Global Scope ya impide que el id de otra organización
     * devuelva algo, y así un tipo sin eventos da un listado vacío y no un error.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'integer', 'between:1,5'],
            'tipo' => ['nullable', 'integer', 'min:1'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{q: ?string, estado: ?string, tipo: ?string, desde: ?string, hasta: ?string}
     */
    public function filtros(): array
    {
        return [
            'q' => $this->validated('q'),
            'estado' => $this->validated('estado'),
            'tipo' => $this->validated('tipo'),
            'desde' => $this->validated('desde'),
            'hasta' => $this->validated('hasta'),
        ];
    }
}
