<?php

namespace App\Http\Requests\Usuario;

use App\Models\User;
use App\Rules\PasswordCabeEnBcrypt;
use App\Services\UserService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * No lleva `id_organizacion`: la organización la fija el servicio desde el
 * inquilino. NULL es el Superadministrador (RN-11) y nunca se pide ni se acepta
 * de la petición.
 */
class StoreUsuarioRequest extends FormRequest
{
    /** Único en toda la plataforma (CLAUDE.md §4). Lo reutiliza el alta de organización (RN-29). */
    public const MENSAJE_USERNAME_REPETIDO = 'Ese nombre de usuario ya está en uso. Los nombres de usuario son únicos en toda la plataforma, no solo en tu organización: probá con otro.';

    public const MENSAJE_USERNAME_FORMATO = 'El nombre de usuario solo admite letras, números, punto, guion y guion bajo.';

    public function authorize(): bool
    {
        return $this->user()->can('create', User::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            // Único en toda la plataforma (CLAUDE.md §4): el mensaje lo dice.
            'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')],
            'password' => ['required', 'string', 'min:8', new PasswordCabeEnBcrypt, 'confirmed'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::in(self::rolesPermitidos())],
        ];
    }

    /**
     * Solo mensajes con redacción propia (CLAUDE.md §3.7).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.unique' => self::MENSAJE_USERNAME_REPETIDO,
            'username.regex' => self::MENSAJE_USERNAME_FORMATO,
            'roles.required' => 'Elegí al menos un rol.',
            'roles.min' => 'Elegí al menos un rol.',
            'roles.*.in' => 'Ese rol no se puede otorgar desde tu cuenta.',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function rolesPermitidos(): array
    {
        return array_map(fn ($rol) => $rol->value, app(UserService::class)->rolesAsignables());
    }
}
