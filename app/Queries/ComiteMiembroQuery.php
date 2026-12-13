<?php

namespace App\Queries;

use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * El equipo de un comité, compartido por la web y la API.
 *
 * Filtros: `q` (nombre, identidad o correo de la persona) y `rol`.
 */
class ComiteMiembroQuery
{
    public function __construct(private readonly InscripcionQuery $personas) {}

    /**
     * @param  array{q?: ?string, rol?: ?string}  $filtros
     * @return LengthAwarePaginator<int, ComiteMiembro>
     */
    public function paginar(ComiteEvento $comite, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar($comite->miembros()->getQuery(), $filtros)
            ->orderBy('id_miembro')
            ->with(['participante', 'rol'])
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * @param  array{q?: ?string, rol?: ?string}  $filtros
     * @return LengthAwarePaginator<int, ComiteMiembro>
     */
    public function paginarPapelera(ComiteEvento $comite, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar($comite->miembros()->onlyTrashed()->getQuery(), $filtros)
            ->orderBy('id_miembro')
            ->with(['participante', 'rol'])
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * @param  Builder<ComiteMiembro>  $consulta
     * @param  array{q?: ?string, rol?: ?string}  $filtros
     * @return Builder<ComiteMiembro>
     */
    private function filtrar(Builder $consulta, array $filtros): Builder
    {
        return $this->personas->porParticipante($consulta, $filtros['q'] ?? null)
            ->when(filled($filtros['rol'] ?? null), fn ($consulta) => $consulta->where('id_rol_comite', (int) $filtros['rol']));
    }
}
