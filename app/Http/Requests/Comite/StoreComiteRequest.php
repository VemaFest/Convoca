<?php

namespace App\Http\Requests\Comite;

use App\Models\ComiteEvento;
use App\Models\Evento;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * No lleva `id_evento`: sale de la URL.
 */
class StoreComiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', ComiteEvento::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nombre_comite' => ['bail', 'required', 'string', 'max:100', $this->nombreDisponible(...)],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * El UNIQUE de la base es por evento y cuenta también los comités en la papelera, así que el mensaje distingue
     * los dos casos. Al editar se excluye el propio registro.
     */
    protected function nombreDisponible(string $atributo, mixed $valor, Closure $fallar): void
    {
        $actual = $this->route('comite');
        /** @var Evento $evento */
        $evento = $actual instanceof ComiteEvento ? $actual->evento : $this->route('evento');

        $existente = $evento->comites()->withTrashed()
            ->where('nombre_comite', $valor)
            ->when($actual instanceof ComiteEvento, fn ($consulta) => $consulta->whereKeyNot($actual->getKey()))
            ->first();

        if ($existente === null) {
            return;
        }

        $fallar($existente->trashed()
            ? 'Ya existe un comité con ese nombre en la papelera; restauralo en vez de crear otro.'
            : 'Ya existe un comité con ese nombre en este evento.');
    }
}
