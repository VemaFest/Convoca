<?php

namespace App\Http\Requests\Participante;

use App\Models\Participante;
use App\Models\Sexo;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * No lleva `id_organizacion`: la fija el modelo desde el inquilino. Solo nombres, apellidos y sexo son obligatorios
 * (RF-M2-02); un campo vacío llega como null, así que varios sin identidad o sin correo no chocan.
 */
class StoreParticipanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Participante::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'identidad' => ['bail', 'nullable', 'string', 'max:20', $this->sinRepetir('Ya existe un participante con esa identidad')],
            'correo_electronico' => ['bail', 'nullable', 'string', 'email', 'max:100', $this->sinRepetir('Ya existe un participante con ese correo')],
            'telefono' => ['nullable', 'string', 'max:20'],
            'fecha_nacimiento' => ['nullable', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:today'],
            'id_sexo' => ['bail', 'required', 'integer', $this->sexoDelCatalogo(...)],
        ];
    }

    /**
     * RF-M2-03: único dentro de la organización (el Global Scope la acota), contando los de la papelera porque la
     * base también los cuenta.
     */
    private function sinRepetir(string $mensaje): Closure
    {
        return function (string $atributo, mixed $valor, Closure $fallar) use ($mensaje): void {
            $actual = $this->route('participante');

            $existente = Participante::withTrashed()
                ->where($atributo, $valor)
                ->when($actual instanceof Participante, fn ($consulta) => $consulta->whereKeyNot($actual->getKey()))
                ->first();

            if ($existente !== null) {
                $fallar($existente->trashed() ? $mensaje.' en la papelera; restauralo en vez de crear otro.' : $mensaje.' en tu organización.');
            }
        };
    }

    private function sexoDelCatalogo(string $atributo, mixed $valor, Closure $fallar): void
    {
        if (! Sexo::query()->whereKey($valor)->exists()) {
            $fallar('Elegí una opción de la lista.');
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fecha_nacimiento.before_or_equal' => 'La fecha de nacimiento no puede ser futura.',
            'fecha_nacimiento.after' => 'Revisá el año de la fecha de nacimiento.',
        ];
    }
}
