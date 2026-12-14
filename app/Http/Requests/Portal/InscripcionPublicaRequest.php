<?php

namespace App\Http\Requests\Portal;

use App\Models\Sexo;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * El formulario público (RF-M6-03). No mira la base de participantes: un «ya existe» acá le contaría a un
 * desconocido quién está registrado. Eso lo resuelve `InscripcionPublicaService`.
 */
class InscripcionPublicaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'id_sexo' => ['bail', 'required', 'integer', $this->sexoDelCatalogo(...)],
            'identidad' => ['nullable', 'string', 'max:20'],
            // Obligatorio: ahí llega la entrada con el QR al confirmarse la inscripción.
            'correo_electronico' => ['required', 'string', 'email', 'max:100'],
            'telefono' => ['required', 'string', 'max:20'],
            'fecha_nacimiento' => ['nullable', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:today'],
            // El contacto de emergencia es opcional, pero a medias no sirve: nombre y teléfono van juntos.
            'nombre_contacto' => ['nullable', 'required_with:telefono_contacto,parentesco', 'string', 'max:150'],
            'parentesco' => ['nullable', 'string', 'max:50'],
            'telefono_contacto' => ['nullable', 'required_with:nombre_contacto', 'string', 'max:20'],
            // Campo trampa (RF-M6-09): está oculto, así que solo lo llena un programa.
            'sitio_web' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sitio_web.prohibited' => 'No pudimos procesar el envío. Recargá la página y volvé a intentarlo.',
            'nombre_contacto.required_with' => 'Escribí el nombre de tu contacto de emergencia, o dejá vacío todo el contacto.',
            'telefono_contacto.required_with' => 'Escribí el teléfono de tu contacto de emergencia, o dejá vacío todo el contacto.',
            'fecha_nacimiento.before_or_equal' => 'La fecha de nacimiento no puede ser futura.',
            'fecha_nacimiento.after' => 'Revisá el año de la fecha de nacimiento.',
        ];
    }

    private function sexoDelCatalogo(string $atributo, mixed $valor, Closure $fallar): void
    {
        if (! Sexo::query()->whereKey($valor)->exists()) {
            $fallar('Elegí una opción de la lista.');
        }
    }

    /** Vuelve siempre al formulario: quien llega de afuera puede no mandar Referer. */
    protected function getRedirectUrl(): string
    {
        return route('portal.inscripcion.create', [$this->route('slug'), $this->route('evento')]);
    }
}
