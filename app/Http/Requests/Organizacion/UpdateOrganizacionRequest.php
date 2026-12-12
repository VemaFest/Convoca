<?php

namespace App\Http\Requests\Organizacion;

/**
 * Edición de una organización. Las mismas reglas que la creación, con tres
 * diferencias que son de negocio:
 *
 * - El slug no se edita: es la URL pública, y si cambiara, el anterior quedaría
 *   libre para otra organización. Un `slug` que llegue en la petición se ignora.
 * - `activa` no se edita acá: activar y suspender es una acción aparte.
 * - `quitar_logo` elimina el logo actual.
 */
class UpdateOrganizacionRequest extends StoreOrganizacionRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('organizacion'));
    }

    /**
     * Una casilla sin marcar no viaja: sin esto, «Quitar logo» quedaría con lo
     * que traiga la petición.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['quitar_logo' => $this->boolean('quitar_logo')]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $reglas = parent::rules();
        unset($reglas['slug'], $reglas['activa']);

        return $reglas + ['quitar_logo' => ['boolean']];
    }
}
