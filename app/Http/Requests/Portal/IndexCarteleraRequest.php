<?php

namespace App\Http\Requests\Portal;

use App\Http\Requests\IndexRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

/**
 * Filtros de la cartelera. Es pública: `authorize()` deja pasar a cualquiera.
 */
class IndexCarteleraRequest extends IndexRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', Rule::in(self::POR_PAGINA)],
        ];
    }

    /**
     * @return array{q: ?string, tipo: ?string}
     */
    public function filtros(): array
    {
        return ['q' => $this->validated('q'), 'tipo' => $this->validated('tipo')];
    }

    /**
     * La redirección habitual volvería «a la página anterior», que para alguien que llega con un enlace roto no
     * existe (y sin Referer termina en la raíz). Se vuelve a la cartelera sin filtros.
     */
    protected function failedValidation(Validator $validator): void
    {
        if (! $this->ajax() && ! $this->expectsJson() && ! $this->is('api/*')) {
            throw new HttpResponseException(redirect()->route('portal.cartelera', $this->route('slug')));
        }

        parent::failedValidation($validator);
    }
}
