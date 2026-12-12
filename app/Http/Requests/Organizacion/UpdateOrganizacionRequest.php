<?php

namespace App\Http\Requests\Organizacion;

use App\Models\Organizacion;

/**
 * Edición de una organización. Las mismas reglas que la creación, con tres
 * diferencias que son de negocio:
 *
 * - El slug no se edita: es la URL pública, y si cambiara, el anterior quedaría
 *   libre para otra organización. Un `slug` que llegue en la petición se ignora.
 * - `activa` no se edita acá: activar y suspender es una acción aparte.
 * - Los datos del primer administrador (RN-29) solo se piden al crear.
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

        $this->separarPar();
    }

    private function esElParActual(): bool
    {
        $organizacion = $this->route('organizacion');

        return $organizacion instanceof Organizacion
            && (int) $this->input('id_plan') === $organizacion->id_plan
            && (int) $this->input('id_modalidad') === $organizacion->id_modalidad;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $reglas = parent::rules();
        // El primer administrador (RN-29) solo se pide al crear.
        unset($reglas['slug'], $reglas['activa'], $reglas['admin_name'], $reglas['admin_username'], $reglas['admin_password']);

        // El par que la organización ya tiene no se vuelve a exigir como tarifa vigente: si esa tarifa
        // (o su plan) se mandó a la papelera después, cambiarle el nombre a la organización no puede fallar.
        // Es el mismo valor que ya está guardado, así que la llave foránea compuesta lo acepta.
        if ($this->esElParActual()) {
            $reglas['id_plan'] = ['required', 'integer'];
            $reglas['id_modalidad'] = ['required', 'integer'];
        }

        return $reglas + ['quitar_logo' => ['boolean']];
    }
}
