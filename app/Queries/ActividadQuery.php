<?php

namespace App\Queries;

use App\Models\ActividadEvento;
use App\Models\Evento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * La agenda de un evento, compartida por la web y la API, en orden cronológico con el id de desempate (RF-M1-11).
 *
 * Filtros: `q` (título, expositor o lugar) y un rango `desde`–`hasta` sobre el día en que empieza la actividad.
 */
class ActividadQuery
{
    /**
     * @param  array{q?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return LengthAwarePaginator<int, ActividadEvento>
     */
    public function paginar(Evento $evento, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar($evento->actividades(), $filtros)
            ->when(filled($filtros['desde'] ?? null), fn ($consulta) => $consulta->whereDate('fecha_hora_inicio', '>=', $filtros['desde']))
            ->when(filled($filtros['hasta'] ?? null), fn ($consulta) => $consulta->whereDate('fecha_hora_inicio', '<=', $filtros['hasta']))
            ->orderBy('fecha_hora_inicio')
            ->orderBy('id_actividad')
            ->with('evento')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * En la papelera el rango mide la fecha de eliminación.
     *
     * @param  array{q?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return LengthAwarePaginator<int, ActividadEvento>
     */
    public function paginarPapelera(Evento $evento, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar($evento->actividades()->onlyTrashed(), $filtros)
            ->when(filled($filtros['desde'] ?? null), fn ($consulta) => $consulta->whereDate('deleted_at', '>=', $filtros['desde']))
            ->when(filled($filtros['hasta'] ?? null), fn ($consulta) => $consulta->whereDate('deleted_at', '<=', $filtros['hasta']))
            ->orderBy('fecha_hora_inicio')
            ->orderBy('id_actividad')
            ->with('evento')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * @param  Builder<ActividadEvento>|HasMany<ActividadEvento, Evento>  $consulta
     * @param  array{q?: ?string}  $filtros
     * @return Builder<ActividadEvento>|HasMany<ActividadEvento, Evento>
     */
    private function filtrar(Builder|HasMany $consulta, array $filtros): Builder|HasMany
    {
        // filled(), no una prueba de verdad: buscar «0» tiene que filtrar. Los comodines se toman literales.
        return $consulta->when(filled($filtros['q'] ?? null), function ($consulta) use ($filtros): void {
            $patron = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filtros['q']).'%';

            $consulta->where(fn ($grupo) => $grupo->where('titulo', 'like', $patron)
                ->orWhere('expositor', 'like', $patron)
                ->orWhere('lugar', 'like', $patron));
        });
    }
}
