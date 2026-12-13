<?php

namespace App\Http\Requests\Evento;

/**
 * Edición: las mismas reglas que la creación, más la casilla para quitar el logo.
 */
class UpdateEventoRequest extends StoreEventoRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('evento'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return parent::rules() + ['quitar_logo' => ['nullable', 'boolean']];
    }

    /**
     * @return array<string, mixed>
     */
    public function datos(): array
    {
        $datos = parent::datos();
        unset($datos['quitar_logo']);

        return $datos;
    }
}
