<?php

namespace App\Http\Requests\Usuario;

use App\Rules\PasswordCabeEnBcrypt;
use Illuminate\Foundation\Http\FormRequest;

class RestablecerPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('restablecerPassword', $this->route('usuario'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'min:8', new PasswordCabeEnBcrypt, 'confirmed'],
        ];
    }
}
