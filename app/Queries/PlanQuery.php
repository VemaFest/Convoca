<?php

namespace App\Queries;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de planes (web y API). Los planes son un
 * catálogo global: no hay filtro por organización.
 */
class PlanQuery
{
    /**
     * @param  array{q?: ?string, incluye_gafetes?: ?string, incluye_informes?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Plan>
     */
    public function paginar(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar(Plan::query(), $filtros)->orderBy('id_plan')->paginate($porPagina)->withQueryString();
    }

    /**
     * Planes en la papelera, con los mismos filtros que el listado.
     *
     * @param  array{q?: ?string, incluye_gafetes?: ?string, incluye_informes?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Plan>
     */
    public function paginarPapelera(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar(Plan::onlyTrashed(), $filtros)->orderBy('id_plan')->paginate($porPagina)->withQueryString();
    }

    /**
     * @param  Builder<Plan>  $consulta
     * @param  array{q?: ?string, incluye_gafetes?: ?string, incluye_informes?: ?string}  $filtros
     * @return Builder<Plan>
     */
    private function filtrar(Builder $consulta, array $filtros): Builder
    {
        return $consulta
            // filled(), no una prueba de verdad: buscar «0» tiene que filtrar.
            ->when(filled($filtros['q'] ?? null), function ($consulta) use ($filtros): void {
                // Agrupado: el OR de la búsqueda no puede escapar de los demás filtros.
                $consulta->where(function ($grupo) use ($filtros): void {
                    $grupo->where('nombre_plan', 'like', '%'.$this->escaparLike($filtros['q']).'%');
                });
            })
            ->when(($filtros['incluye_gafetes'] ?? null) !== null, function ($consulta) use ($filtros): void {
                $consulta->where('incluye_gafetes', (bool) $filtros['incluye_gafetes']);
            })
            ->when(($filtros['incluye_informes'] ?? null) !== null, function ($consulta) use ($filtros): void {
                $consulta->where('incluye_informes', (bool) $filtros['incluye_informes']);
            });
    }

    /**
     * Los comodines del usuario se toman literales.
     */
    private function escaparLike(string $texto): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $texto);
    }
}
