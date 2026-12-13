<?php

namespace App\Http\Requests\Asistencia;

use App\Http\Requests\IndexRequest;
use App\Models\AsistenciaEvento;
use App\Queries\RegistroEntradaQuery;
use Illuminate\Validation\Rule;

class IndexRegistroEntradaRequest extends IndexRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', AsistenciaEvento::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::in(RegistroEntradaQuery::ESTADOS)],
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
