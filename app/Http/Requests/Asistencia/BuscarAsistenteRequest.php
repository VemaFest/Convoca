<?php

namespace App\Http\Requests\Asistencia;

use App\Http\Requests\IndexRequest;
use App\Models\AsistenciaEvento;
use Illuminate\Validation\Rule;

class BuscarAsistenteRequest extends IndexRequest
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
            'q' => ['required', 'string', 'max:100'],
            'id_evento' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{q: string, id_evento: ?string}
     */
    public function filtros(): array
    {
        return ['q' => $this->validated('q'), 'id_evento' => $this->validated('id_evento')];
    }
}
