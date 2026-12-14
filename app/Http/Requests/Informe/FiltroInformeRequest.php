<?php

namespace App\Http\Requests\Informe;

use App\Http\Requests\IndexRequest;
use Illuminate\Validation\Rule;

/** Los filtros de todos los informes. Quién puede verlo depende del informe: lo decide el controlador. */
class FiltroInformeRequest extends IndexRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'evento' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'integer', 'min:1'],
            'pago' => ['nullable', Rule::in(['Sin costo', 'Pagado', 'Parcial', 'Pendiente'])],
            'asistencia' => ['nullable', Rule::in(['Presente', 'Ausente'])],
            'metodo' => ['nullable', 'integer', 'min:1'],
            'comite' => ['nullable', 'integer', 'min:1'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'formato' => ['nullable', Rule::in(['pdf', 'xlsx'])],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filtros(): array
    {
        return array_diff_key($this->validated(), array_flip(['formato', 'per_page', 'page']));
    }

    public function formato(): ?string
    {
        return $this->validated('formato');
    }
}
