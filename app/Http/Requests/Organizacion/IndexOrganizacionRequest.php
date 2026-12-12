<?php

namespace App\Http\Requests\Organizacion;

use App\Models\Organizacion;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class IndexOrganizacionRequest extends FormRequest
{
    /** Valores permitidos de «por página». */
    public const POR_PAGINA = [10, 15, 25, 50];

    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Organizacion::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'id_plan' => ['nullable', 'integer', 'min:1'],
            'activa' => ['nullable', Rule::in(['0', '1'])],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Una petición del listado dinámico con un parámetro inválido recibe un 422 en
     * lugar de la redirección habitual: el JS de isc305 toma toda redirección por
     * una sesión expirada y mostraría un aviso falso.
     *
     * Es el tercer IndexXRequest con este override: toca extraer la clase base
     * (nota de CLAUDE.md §3.7). Queda anotado para el cierre de la entidad.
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
     * Filtros que entiende OrganizacionQuery, sin los de paginación.
     *
     * @return array{q: ?string, id_plan: ?string, activa: ?string}
     */
    public function filtros(): array
    {
        return [
            'q' => $this->validated('q'),
            'id_plan' => $this->validated('id_plan'),
            'activa' => $this->validated('activa'),
        ];
    }
}
