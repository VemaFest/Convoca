<?php

namespace App\Http\Requests\Tarea;

use App\Models\ComiteEvento;
use App\Models\TareaComite;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * No lleva `id_comite` (sale de la URL) ni el estado (RF-M5-07, tiene su propia acción).
 */
class StoreTareaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', TareaComite::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'fecha_limite' => ['nullable', 'date_format:Y-m-d'],
            // RF-M5-06: un miembro vigente de ese comité, o ninguno.
            'id_miembro' => ['bail', 'nullable', 'integer', function (string $atributo, mixed $valor, Closure $fallar): void {
                if (! $this->comite()->miembros()->whereKey($valor)->exists()) {
                    $fallar('Elegí a alguien del equipo de este comité.');
                }
            }],
        ];
    }

    /**
     * Los campos de la tarea, sin el responsable, que no es asignable en masa.
     *
     * @return array<string, mixed>
     */
    public function datos(): array
    {
        return $this->safe()->only(['titulo', 'descripcion', 'fecha_limite']);
    }

    public function idMiembro(): ?int
    {
        $valor = $this->validated('id_miembro');

        return $valor === null ? null : (int) $valor;
    }

    protected function comite(): ComiteEvento
    {
        return $this->route('comite');
    }
}
