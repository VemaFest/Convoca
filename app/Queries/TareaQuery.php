<?php

namespace App\Queries;

use App\Models\ComiteEvento;
use App\Models\TareaComite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Las tareas de un comité, compartidas por la web y la API.
 *
 * Filtros: `q` (título o descripción).
 */
class TareaQuery
{
    /**
     * @param  array{q?: ?string}  $filtros
     * @return LengthAwarePaginator<int, TareaComite>
     */
    public function paginar(ComiteEvento $comite, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar($comite->tareas()->getQuery(), $filtros)
            ->orderBy('id_tarea')
            ->with(['responsable.participante', 'estado'])
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * @param  Builder<TareaComite>  $consulta
     * @param  array{q?: ?string}  $filtros
     * @return Builder<TareaComite>
     */
    private function filtrar(Builder $consulta, array $filtros): Builder
    {
        // filled(), no una prueba de verdad: buscar «0» tiene que filtrar. Los comodines se toman literales.
        return $consulta->when(filled($filtros['q'] ?? null), function ($consulta) use ($filtros): void {
            $patron = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filtros['q']).'%';

            $consulta->where(fn ($grupo) => $grupo->where('titulo', 'like', $patron)->orWhere('descripcion', 'like', $patron));
        });
    }
}
