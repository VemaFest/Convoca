<?php

namespace App\Queries;

use App\Models\Plan;
use App\Models\PlanTarifa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Tarifas de un plan. No hay listado global: se alcanzan siempre a través de su plan.
 */
class PlanTarifaQuery
{
    /**
     * @param  array{q?: ?string, con_precio?: ?string}  $filtros
     * @return LengthAwarePaginator<int, PlanTarifa>
     */
    public function paginar(Plan $plan, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar($plan->tarifas(), $filtros)->orderBy('id_tarifa')->paginate($porPagina)->withQueryString();
    }

    /**
     * Tarifas de la papelera del plan, con los mismos filtros que el listado.
     *
     * @param  array{q?: ?string, con_precio?: ?string}  $filtros
     * @return LengthAwarePaginator<int, PlanTarifa>
     */
    public function paginarPapelera(Plan $plan, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar($plan->tarifas()->onlyTrashed(), $filtros)->orderBy('id_tarifa')->paginate($porPagina)->withQueryString();
    }

    /**
     * @param  Builder<PlanTarifa>|HasMany<PlanTarifa, Plan>  $consulta
     * @param  array{q?: ?string, con_precio?: ?string}  $filtros
     */
    private function filtrar(Builder|HasMany $consulta, array $filtros): Builder|HasMany
    {
        return $consulta
            ->with('modalidad')
            // filled(), no una prueba de verdad: buscar «0» tiene que filtrar.
            ->when(filled($filtros['q'] ?? null), function ($consulta) use ($filtros): void {
                $consulta->whereHas('modalidad', function ($modalidad) use ($filtros): void {
                    $modalidad->where('nombre_modalidad', 'like', '%'.$this->escaparLike($filtros['q']).'%');
                });
            })
            ->when(($filtros['con_precio'] ?? null) !== null, function ($consulta) use ($filtros): void {
                // «Con precio» incluye el 0 (gratis); «por definir» es NULL.
                $filtros['con_precio'] === '1'
                    ? $consulta->whereNotNull('precio')
                    : $consulta->whereNull('precio');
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
