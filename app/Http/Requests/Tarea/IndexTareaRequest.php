<?php

namespace App\Http\Requests\Tarea;

use App\Http\Requests\IndexRequest;
use App\Models\EstadoTarea;
use App\Models\TareaComite;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Validation\Rule;

class IndexTareaRequest extends IndexRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', TareaComite::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'integer', Rule::in(array_keys(CatalogosSeeder::CATALOGOS[EstadoTarea::class]))],
            'vencidas' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', Rule::in(self::POR_PAGINA)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{q: ?string, estado: ?int, vencidas: bool}
     */
    public function filtros(): array
    {
        $estado = $this->validated('estado');

        return ['q' => $this->validated('q'), 'estado' => $estado === null ? null : (int) $estado, 'vencidas' => $this->boolean('vencidas')];
    }
}
