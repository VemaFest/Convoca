<?php

namespace App\Http\Requests\Evento;

use App\Http\Requests\Organizacion\StoreOrganizacionRequest;
use App\Models\Evento;
use App\Models\Sede;
use App\Models\TipoEvento;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

/**
 * No lleva `id_organizacion` (la fija el modelo desde el inquilino) ni estado (todo evento nace en Borrador).
 */
class StoreEventoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Evento::class);
    }

    /**
     * `datetime-local` manda «2027-03-10T08:00»; se acepta también con espacio, que es como lo manda la API.
     */
    protected function prepareForValidation(): void
    {
        foreach (['fecha_inicio', 'fecha_fin'] as $campo) {
            if (is_string($this->input($campo))) {
                $this->merge([$campo => str_replace('T', ' ', $this->input($campo))]);
            }
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nombre_evento' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'id_tipo_evento' => ['bail', 'required', 'integer', $this->tipoDeLaOrganizacion(...)],
            'id_sede' => ['bail', 'nullable', 'integer', $this->sedeDeLaOrganizacion(...)],
            'fecha_inicio' => ['bail', 'required', 'date_format:Y-m-d H:i'],
            'fecha_fin' => ['bail', 'required', 'date_format:Y-m-d H:i', 'after_or_equal:fecha_inicio'],
            'cupo' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'costo' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'logo' => ['nullable', 'file', 'mimes:'.implode(',', StoreOrganizacionRequest::LOGO_TIPOS), 'max:'.StoreOrganizacionRequest::LOGO_MAX_KB],
        ];
    }

    /**
     * Lo validado sin el archivo, que no es una columna: el servicio lo guarda y asigna la ruta.
     *
     * @return array<string, mixed>
     */
    public function datos(): array
    {
        return Arr::except($this->validated(), 'logo');
    }

    /**
     * RN-01 / RF-M1-07: el Global Scope y el borrado suave del modelo dejan solo los tipos activos de la
     * organización en la que se actúa. Uno ajeno, uno borrado y uno que no existe se contestan igual.
     */
    protected function tipoDeLaOrganizacion(string $atributo, mixed $valor, Closure $fallar): void
    {
        if (! TipoEvento::query()->whereKey($valor)->exists()) {
            $fallar('Elegí un tipo de evento de tu organización.');
        }
    }

    protected function sedeDeLaOrganizacion(string $atributo, mixed $valor, Closure $fallar): void
    {
        if (! Sede::query()->whereKey($valor)->exists()) {
            $fallar('Elegí una sede de tu organización, o dejala sin definir.');
        }
    }

    /**
     * Solo los mensajes con redacción propia (CLAUDE.md §3.7).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fecha_fin.after_or_equal' => 'El evento no puede terminar antes de empezar.',
            'cupo.min' => 'El cupo es de al menos una persona; dejalo vacío si no hay límite.',
            'costo.required' => 'Poné el costo; si el evento es gratuito, 0.',
            'costo.min' => 'El costo no puede ser negativo.',
            'logo.mimes' => 'El logo debe ser una imagen PNG, JPG o WebP.',
            'logo.max' => 'El logo no puede pesar más de 2 MB.',
            'logo.uploaded' => 'No se pudo subir el logo; probá con una imagen más liviana.',
        ];
    }
}
