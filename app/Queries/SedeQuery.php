<?php

namespace App\Queries;

use App\Models\Sede;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de sedes (web y API). El filtro por organización lo pone el Global
 * Scope de `Sede`: acá no se repite ni se quita.
 *
 * Filtros: `q` (nombre o dirección), `coordenadas` ('1' con, '0' sin) y un rango de fechas, `desde` y
 * `hasta`, que mide la fecha de creación en el listado y la de eliminación en la papelera.
 */
class SedeQuery
{
    /**
     * @param  array{q?: ?string, coordenadas?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Sede>
     */
    public function paginar(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar(Sede::query(), $filtros, 'created_at')->orderBy('id_sede')->paginate($porPagina)->withQueryString();
    }

    /**
     * @param  array{q?: ?string, coordenadas?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Sede>
     */
    public function paginarPapelera(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar(Sede::onlyTrashed(), $filtros, 'deleted_at')->orderBy('id_sede')->paginate($porPagina)->withQueryString();
    }

    /**
     * @param  Builder<Sede>  $consulta
     * @param  array{q?: ?string, coordenadas?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return Builder<Sede>
     */
    private function filtrar(Builder $consulta, array $filtros, string $campoDeFecha): Builder
    {
        return $consulta
            // filled(), no una prueba de verdad: buscar «0» tiene que filtrar.
            ->when(filled($filtros['q'] ?? null), function ($consulta) use ($filtros): void {
                $patron = '%'.$this->escaparLike($filtros['q']).'%';

                // Agrupado: sin el paréntesis, el `orWhere` se saltaría la papelera.
                $consulta->where(function ($grupo) use ($patron): void {
                    $grupo->where('nombre_sede', 'like', $patron)->orWhere('direccion', 'like', $patron);
                });
            })
            // `!== null`, para distinguir el «0» (sin coordenadas) del «sin filtro». Van las dos o ninguna, así que basta mirar una.
            ->when(($filtros['coordenadas'] ?? null) !== null, function ($consulta) use ($filtros): void {
                $filtros['coordenadas'] === '1' ? $consulta->whereNotNull('latitud') : $consulta->whereNull('latitud');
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
