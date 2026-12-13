<?php

namespace App\Http\Requests\Usuario;

use App\Models\Participante;
use App\Models\User;
use App\Rules\PasswordCabeEnBcrypt;
use App\Services\UserService;
use Closure;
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
            'id_participante' => self::reglasDeParticipante(),
        ];
    }

    /**
     * Solo mensajes con redacción propia (CLAUDE.md §3.7).
     *
     * @return array<string, string>
     */
    /**
     * RF-M0-08 / RN-10: un participante de la organización (el Global Scope deja fuera los ajenos y los de la
     * papelera) que no esté vinculado a otro usuario. El que el usuario ya tenía se acepta siempre.
     *
     * @return array<int, mixed>
     */
    public static function reglasDeParticipante(?User $actual = null): array
    {
        return ['sometimes', 'bail', 'nullable', 'integer', function (string $atributo, mixed $valor, Closure $fallar) use ($actual): void {
            if ($actual !== null && (int) $valor === $actual->id_participante) {
                return;
            }

            if (! Participante::query()->whereKey($valor)->exists()) {
                $fallar('Elegí un participante de tu organización.');
            } elseif (User::where('id_participante', $valor)->exists()) {
                $fallar('Ese participante ya está vinculado a otro usuario.');
            }
        }];
    }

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
