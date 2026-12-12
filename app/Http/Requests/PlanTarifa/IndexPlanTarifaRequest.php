<?php

namespace App\Http\Requests\PlanTarifa;

use App\Models\PlanTarifa;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class IndexPlanTarifaRequest extends FormRequest
{
    /** Valores permitidos de «por página». */
    public const POR_PAGINA = [10, 15, 25, 50];

    public function authorize(): bool
    {
        return $this->user()->can('viewAny', PlanTarifa::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'con_precio' => ['nullable', Rule::in(['0', '1'])],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Igual que IndexPlanRequest: un 422 en AJAX, porque el JS de isc305 toma toda
     * redirección por una sesión expirada. Segundo caso de este override; al
     * tercero se extrae la clase base (CLAUDE.md §3.7).
     */
    protected function failedValidation(Validator $validator): void
    {
        if ($this->ajax()) {
            throw new HttpResponseException(response('Parámetros de búsqueda inválidos.', 422));
        }

        parent::failedValidation($validator);
    }

    public function porPagina(): int
    {
        return (int) ($this->validated('per_page') ?? 15);
    }

    /**
     * @return array{q: ?string, con_precio: ?string}
     */
    public function filtros(): array
    {
        return [
            'q' => $this->validated('q'),
            'con_precio' => $this->validated('con_precio'),
        ];
    }
}
