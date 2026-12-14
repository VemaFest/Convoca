<?php

namespace App\Queries;

use App\Models\ComiteEvento;
use App\Models\Evento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Los comités de un evento, compartidos por la web y la API.
 *
 * Filtros: `q` (nombre o descripción) y un rango `desde`–`hasta` sobre la fecha de creación.
 */
class ComiteQuery
{
    /**
     * @param  array{q?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return LengthAwarePaginator<int, ComiteEvento>
     */
    public function paginar(Evento $evento, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar($evento->comites(), $filtros, 'created_at')
            ->withCount(['miembros', 'tareas'])
            ->orderBy('id_comite')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * En la papelera el rango mide la fecha de eliminación.
     *
     * @param  array{q?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return LengthAwarePaginator<int, ComiteEvento>
     */
    public function paginarPapelera(Evento $evento, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar($evento->comites()->onlyTrashed(), $filtros, 'deleted_at')
            ->orderBy('id_comite')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * @param  Builder<ComiteEvento>|HasMany<ComiteEvento, Evento>  $consulta
     * @param  array{q?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return Builder<ComiteEvento>|HasMany<ComiteEvento, Evento>
     */
    private function filtrar(Builder|HasMany $consulta, array $filtros, string $campoDeFecha): Builder|HasMany
    {
        return $consulta
            // filled(), no una prueba de verdad: buscar «0» tiene que filtrar. Los comodines se toman literales.
            ->when(filled($filtros['q'] ?? null), function ($consulta) use ($filtros): void {
                $patron = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filtros['q']).'%';

                $consulta->where(fn ($grupo) => $grupo->where('nombre_comite', 'like', $patron)
                    ->orWhere('descripcion', 'like', $patron));
            })
            ->when(filled($filtros['desde'] ?? null), fn ($consulta) => $consulta->whereDate($campoDeFecha, '>=', $filtros['desde']))
            ->when(filled($filtros['hasta'] ?? null), fn ($consulta) => $consulta->whereDate($campoDeFecha, '<=', $filtros['hasta']));
    }
}
