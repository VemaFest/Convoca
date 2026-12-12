<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Base de los Form Requests de los listados (IndexXRequest). Lleva lo que es
 * igual en todos: los valores de «por página», su lectura y la respuesta a un
 * parámetro inválido. Cada hijo declara su `authorize()`, sus `rules()` (que
 * incluyen `per_page` con `self::POR_PAGINA`) y sus `filtros()`.
 */
abstract class IndexRequest extends FormRequest
{
    /** Valores permitidos de «por página». */
    public const POR_PAGINA = [10, 15, 25, 50];

    /**
     * Una petición del listado dinámico con un parámetro inválido recibe un 422 en
     * lugar de la redirección habitual: el JS de isc305 toma toda redirección por
     * una sesión expirada y mostraría un aviso falso.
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
}
