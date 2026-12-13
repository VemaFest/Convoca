<?php

namespace App\Http\Requests\Miembro;

use Illuminate\Foundation\Http\FormRequest;

/**
 * De un miembro solo cambia su rol: la persona y el comité no.
 */
class UpdateMiembroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('miembro'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['id_rol_comite' => StoreMiembroRequest::reglasDeRol()];
    }
}
