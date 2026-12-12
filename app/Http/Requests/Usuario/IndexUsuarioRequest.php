<?php

namespace App\Http\Requests\Usuario;

use App\Enums\Rol;
use App\Http\Requests\IndexRequest;
use App\Models\User;
use Illuminate\Validation\Rule;

class IndexUsuarioRequest extends IndexRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', User::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'rol' => ['nullable', Rule::in(array_map(fn (Rol $rol) => $rol->value, Rol::deOrganizacion()))],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{q: ?string, rol: ?string}
     */
    public function filtros(): array
    {
        return [
            'q' => $this->validated('q'),
            'rol' => $this->validated('rol'),
        ];
    }
}
