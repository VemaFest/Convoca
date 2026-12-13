<?php

namespace App\Http\Requests\Sede;

use App\Models\Sede;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * No lleva `id_organizacion`: la fija el modelo desde el inquilino y la petición no la decide.
 */
class StoreSedeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Sede::class);
    }

    /**
     * Las coordenadas van las dos o ninguna (RN-17). `required_with` cubre «una con valor y la otra
     * vacía»; `present_with` cubre la petición que manda solo una clave, aunque sea en null: sin ella,
     * un PUT con `latitud: null` borraría una coordenada y dejaría la otra.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nombre_sede' => ['required', 'string', 'max:150', $this->nombreDisponible(...)],
            'direccion' => ['nullable', 'string', 'max:255'],
            'latitud' => ['present_with:longitud', 'nullable', 'required_with:longitud', 'numeric', 'between:-90,90'],
            'longitud' => ['present_with:latitud', 'nullable', 'required_with:latitud', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * El UNIQUE de la base es por organización y cuenta también las sedes en la papelera, así que el
     * mensaje distingue los dos casos. `withTrashed()` conserva el Global Scope: solo mira la organización
     * en la que se actúa. Al editar se excluye el propio registro.
     */
    protected function nombreDisponible(string $atributo, mixed $valor, Closure $fallar): void
    {
        $actual = $this->route('sede');

        $existente = Sede::withTrashed()
            ->where('nombre_sede', $valor)
            ->when($actual instanceof Sede, fn ($consulta) => $consulta->whereKeyNot($actual->getKey()))
            ->first();

        if ($existente === null) {
            return;
        }

        $fallar($existente->trashed()
            ? 'Ya existe una sede con ese nombre en la papelera; restaurala en vez de crear otra.'
            : 'Ya existe una sede con ese nombre en tu organización.');
    }

    /**
     * Solo los mensajes con redacción propia (CLAUDE.md §3.7).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'latitud.required_with' => 'Poné también la latitud, o dejá las dos coordenadas vacías.',
            'latitud.present_with' => 'Poné también la latitud, o dejá las dos coordenadas vacías.',
            'latitud.numeric' => 'La latitud es un número con punto decimal, por ejemplo 14.081700.',
            'latitud.between' => 'La latitud va entre -90 y 90.',
            'longitud.required_with' => 'Poné también la longitud, o dejá las dos coordenadas vacías.',
            'longitud.present_with' => 'Poné también la longitud, o dejá las dos coordenadas vacías.',
            'longitud.numeric' => 'La longitud es un número con punto decimal, por ejemplo -87.206800.',
            'longitud.between' => 'La longitud va entre -180 y 180.',
        ];
    }
}
