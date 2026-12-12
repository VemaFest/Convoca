<?php

namespace App\Http\Requests\TipoEvento;

use App\Models\TipoEvento;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * No lleva `id_organizacion`: la fija el modelo desde el inquilino y la petición no la decide.
 */
class StoreTipoEventoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', TipoEvento::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nombre_tipo_evento' => ['required', 'string', 'max:80', $this->nombreDisponible(...)],
        ];
    }

    /**
     * El UNIQUE de la base es por organización y cuenta también los tipos en la papelera, así que el
     * mensaje distingue los dos casos. `withTrashed()` conserva el Global Scope: solo mira la organización
     * en la que se actúa. Al editar se excluye el propio registro.
     */
    protected function nombreDisponible(string $atributo, mixed $valor, Closure $fallar): void
    {
        $actual = $this->route('tipo_evento');

        $existente = TipoEvento::withTrashed()
            ->where('nombre_tipo_evento', $valor)
            ->when($actual instanceof TipoEvento, fn ($consulta) => $consulta->whereKeyNot($actual->getKey()))
            ->first();

        if ($existente === null) {
            return;
        }

        $fallar($existente->trashed()
            ? 'Ya existe un tipo de evento con ese nombre en la papelera; restauralo en vez de crear otro.'
            : 'Ya existe un tipo de evento con ese nombre en tu organización.');
    }

    /**
     * Solo los mensajes con redacción propia (CLAUDE.md §3.7).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre_tipo_evento.max' => 'El nombre no puede pasar de 80 caracteres.',
        ];
    }
}
