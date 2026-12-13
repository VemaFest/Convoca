<?php

namespace App\Http\Requests\Contacto;

use App\Models\ContactoEmergencia;
use Illuminate\Foundation\Http\FormRequest;

/**
 * No lleva `id_participante`: sale de la URL.
 */
class StoreContactoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', ContactoEmergencia::class);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'nombre_contacto' => ['required', 'string', 'max:150'],
            'parentesco' => ['nullable', 'string', 'max:50'],
            'telefono' => ['required', 'string', 'max:20'],
        ];
    }
}
