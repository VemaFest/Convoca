<?php

namespace App\Http\Requests\Asistencia;

use App\Http\Requests\IndexRequest;
use App\Models\AsistenciaEvento;
use Illuminate\Validation\Rule;

class IndexAsistenciaRequest extends IndexRequest
{
    /** Los valores que calcula `vista_asistencia_evento`. */
    public const ASISTENCIAS = ['Presente', 'Ausente'];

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
            'asistencia' => ['nullable', Rule::in(self::ASISTENCIAS)],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{q: ?string, asistencia: ?string}
     */
    public function filtros(): array
    {
        return ['q' => $this->validated('q'), 'asistencia' => $this->validated('asistencia')];
    }
}
