<?php

namespace App\Http\Requests\Usuario;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Solo nombre y roles. El nombre de usuario no se cambia, la contraseña tiene su
 * propia pantalla y la organización nunca viaja en la petición.
 */
class UpdateUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('usuario'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::in(StoreUsuarioRequest::rolesPermitidos())],
            'id_participante' => StoreUsuarioRequest::reglasDeParticipante($this->route('usuario')),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'roles.required' => 'Elegí al menos un rol.',
            'roles.min' => 'Elegí al menos un rol.',
            'roles.*.in' => 'Ese rol no se puede otorgar desde tu cuenta.',
        ];
    }
}
