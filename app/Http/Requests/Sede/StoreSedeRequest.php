<?php

namespace App\Http\Requests\Sede;

use App\Models\Sede;
use App\Support\CoordenadasPegadas;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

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
     * Cuando manda lo pegado, lo que se valida son sus coordenadas. Se hace acá y no en la petición para que,
     * al volver con errores, los campos reflejen lo que se envió y no lo que se sacó de lo pegado.
     *
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        $datos = parent::validationData();

        if (! $this->mandaLoPegado()) {
            return $datos;
        }

        $pegado = $this->input('coordenadas_pegadas');

        // Sin nombre escrito, el del lugar que trae el enlace. Con JavaScript ya viene puesto.
        if (blank($datos['nombre_sede'] ?? null) && ($nombre = CoordenadasPegadas::nombre($pegado)) !== null) {
            $datos['nombre_sede'] = $nombre;
        }

        return array_merge($datos, CoordenadasPegadas::partir($pegado) ?? []);
    }

    /**
     * Lo validado sin el auxiliar de entrada, que no es una columna.
     *
     * @return array<string, mixed>
     */
    public function datos(): array
    {
        return Arr::except($this->validated(), 'coordenadas_pegadas');
    }

    /**
     * Lo escrito a mano manda sobre lo pegado. «A mano» es una coordenada con valor distinto del guardado: al
     * editar sin JavaScript los campos viajan con lo que ya había, y eso no puede tapar lo que se pegó. El
     * auxiliar es del formulario: la API no lo usa.
     */
    private function mandaLoPegado(): bool
    {
        if ($this->is('api/*') || ! is_string($this->input('coordenadas_pegadas'))) {
            return false;
        }

        $sede = $this->route('sede');

        foreach (['latitud', 'longitud'] as $campo) {
            $escrito = $this->input($campo);

            if (filled($escrito) && $escrito !== ($sede instanceof Sede ? $sede->{$campo} : null)) {
                return false;
            }
        }

        return true;
    }

    private function seEntiendeLoPegado(string $atributo, mixed $valor, Closure $fallar): void
    {
        if (! $this->mandaLoPegado() || CoordenadasPegadas::partir($valor) !== null) {
            return;
        }

        $comoCopiarlas = 'En Google Maps, hacé clic derecho sobre el lugar y copiá las coordenadas que aparecen arriba del menú.';

        $fallar(CoordenadasPegadas::esEnlaceCorto($valor)
            ? 'Ese es el enlace corto del botón Compartir y no trae las coordenadas. '.$comoCopiarlas
            : 'No encontré coordenadas en ese texto. '.$comoCopiarlas);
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
            'coordenadas_pegadas' => ['bail', 'nullable', 'string', 'max:4000', $this->seEntiendeLoPegado(...)],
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
