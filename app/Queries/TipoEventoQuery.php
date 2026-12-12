<?php

namespace App\Queries;

use App\Models\TipoEvento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de tipos de evento (web y API). El filtro por organización lo pone el
 * Global Scope de `TipoEvento`: acá no se repite ni se quita.
 *
 * Filtros: `q` (nombre) y un rango de fechas, `desde` y `hasta`, que mide la fecha de creación en el
 * listado y la de eliminación en la papelera.
 */
class TipoEventoQuery
{
    /**
     * @param  array{q?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return LengthAwarePaginator<int, TipoEvento>
     */
    public function paginar(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar(TipoEvento::query(), $filtros, 'created_at')->orderBy('id_tipo_evento')->paginate($porPagina)->withQueryString();
    }

    /**
     * @param  array{q?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return LengthAwarePaginator<int, TipoEvento>
     */
    public function paginarPapelera(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar(TipoEvento::onlyTrashed(), $filtros, 'deleted_at')->orderBy('id_tipo_evento')->paginate($porPagina)->withQueryString();
    }

    /**
     * @param  Builder<TipoEvento>  $consulta
     * @param  array{q?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return Builder<TipoEvento>
     */
    private function filtrar(Builder $consulta, array $filtros, string $campoDeFecha): Builder
    {
        return $consulta
            // filled(), no una prueba de verdad: buscar «0» tiene que filtrar.
            ->when(filled($filtros['q'] ?? null), function ($consulta) use ($filtros): void {
                $consulta->where(function ($grupo) use ($filtros): void {
                    $grupo->where('nombre_tipo_evento', 'like', '%'.$this->escaparLike($filtros['q']).'%');
                });
            })
            ->when(filled($filtros['desde'] ?? null), fn ($consulta) => $consulta->whereDate($campoDeFecha, '>=', $filtros['desde']))
            ->when(filled($filtros['hasta'] ?? null), fn ($consulta) => $consulta->whereDate($campoDeFecha, '<=', $filtros['hasta']));
    }

    /**
     * Los comodines del usuario se toman literales.
     */
    private function escaparLike(string $texto): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $texto);
    }
}
