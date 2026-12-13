<?php

namespace App\Queries;

use App\Models\Inscripcion;
use App\Models\Pago;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Los pagos de una inscripción, en el orden en que se hicieron.
 *
 * Filtros: `q` (referencia), `metodo` y un rango `desde`–`hasta` sobre la fecha del pago.
 */
class PagoQuery
{
    /**
     * @param  array{q?: ?string, metodo?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Pago>
     */
    public function paginar(Inscripcion $inscripcion, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->ordenarYPaginar($this->filtrar($inscripcion->pagos()->getQuery(), $filtros, 'fecha_pago'), $porPagina);
    }

    /**
     * Los anulados. El rango mide cuándo se anularon.
     *
     * @param  array{q?: ?string, metodo?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Pago>
     */
    public function paginarPapelera(Inscripcion $inscripcion, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->ordenarYPaginar($this->filtrar($inscripcion->pagos()->getQuery()->onlyTrashed(), $filtros, 'deleted_at'), $porPagina);
    }

    /**
     * @param  Builder<Pago>  $consulta
     * @param  array{q?: ?string, metodo?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return Builder<Pago>
     */
    private function filtrar(Builder $consulta, array $filtros, string $campoDeFecha): Builder
    {
        return $consulta
            // filled(), no una prueba de verdad: buscar «0» tiene que filtrar. Los comodines se toman literales.
            ->when(filled($filtros['q'] ?? null), function ($consulta) use ($filtros): void {
                $consulta->where('referencia', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filtros['q']).'%');
            })
            ->when(filled($filtros['metodo'] ?? null), fn ($consulta) => $consulta->where('id_metodo_pago', $filtros['metodo']))
            ->when(filled($filtros['desde'] ?? null), fn ($consulta) => $consulta->whereDate($campoDeFecha, '>=', $filtros['desde']))
            ->when(filled($filtros['hasta'] ?? null), fn ($consulta) => $consulta->whereDate($campoDeFecha, '<=', $filtros['hasta']));
    }

    /**
     * @param  Builder<Pago>  $consulta
     * @return LengthAwarePaginator<int, Pago>
     */
    private function ordenarYPaginar(Builder $consulta, int $porPagina): LengthAwarePaginator
    {
        return $consulta->with('metodo')->orderBy('fecha_pago')->orderBy('id_pago')->paginate($porPagina)->withQueryString();
    }
}
