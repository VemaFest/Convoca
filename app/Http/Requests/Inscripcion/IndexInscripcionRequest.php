<?php

namespace App\Http\Requests\Inscripcion;

use App\Http\Requests\Asistencia\IndexAsistenciaRequest;
use App\Http\Requests\IndexRequest;
use App\Models\Inscripcion;
use Illuminate\Validation\Rule;

class IndexInscripcionRequest extends IndexRequest
{
    /** Los valores que calcula `vista_inscripciones_saldo`. */
    public const ESTADOS_DE_PAGO = ['Sin costo', 'Pendiente', 'Parcial', 'Pagado'];

    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Inscripcion::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'integer'],
            'pago' => ['nullable', Rule::in(self::ESTADOS_DE_PAGO)],
            'asistencia' => ['nullable', Rule::in(IndexAsistenciaRequest::ASISTENCIAS)],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{q: ?string, estado: ?string, pago: ?string, asistencia: ?string}
     */
    public function filtros(): array
    {
        return [
            'q' => $this->validated('q'),
            'estado' => $this->validated('estado'),
            'pago' => $this->validated('pago'),
            'asistencia' => $this->validated('asistencia'),
        ];
    }
}
