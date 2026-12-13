<?php

namespace App\Queries;

use App\Models\Evento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de eventos (web y API). El filtro por organización lo pone el Global Scope de
 * `Evento`: acá no se repite ni se quita.
 *
 * Filtros (RF-M1-13): `q` (nombre), `estado`, `tipo` y un rango `desde`–`hasta` sobre las fechas DEL EVENTO: entra
 * todo evento que ocurra en algún momento del rango, también el que empezó antes y sigue.
 *
 * El cupo y lo cobrado por evento salen de `vista_eventos_resumen` (CLAUDE.md §3.2), que depende de las
 * inscripciones: se une al listado en el módulo 3.
 *
 * Orden: la fecha de inicio, del más reciente al más antiguo, con el id de desempate (también en la papelera).
 */
class EventoQuery
{
    /**
     * @param  array{q?: ?string, estado?: ?string, tipo?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Evento>
     */
    public function paginar(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar(Evento::query(), $filtros)
            ->when(filled($filtros['desde'] ?? null), fn ($consulta) => $consulta->whereDate('fecha_fin', '>=', $filtros['desde']))
            ->when(filled($filtros['hasta'] ?? null), fn ($consulta) => $consulta->whereDate('fecha_inicio', '<=', $filtros['hasta']))
            ->with(['tipoEvento', 'estado'])
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id_evento')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * En la papelera el rango mide la fecha de eliminación.
     *
     * @param  array{q?: ?string, estado?: ?string, tipo?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Evento>
     */
    public function paginarPapelera(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar(Evento::onlyTrashed(), $filtros)
            ->when(filled($filtros['desde'] ?? null), fn ($consulta) => $consulta->whereDate('deleted_at', '>=', $filtros['desde']))
            ->when(filled($filtros['hasta'] ?? null), fn ($consulta) => $consulta->whereDate('deleted_at', '<=', $filtros['hasta']))
            ->with(['tipoEvento', 'estado'])
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id_evento')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * Lo común al listado y a la papelera; el rango de fechas lo pone cada uno sobre su columna.
     *
     * @param  Builder<Evento>  $consulta
     * @param  array{q?: ?string, estado?: ?string, tipo?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return Builder<Evento>
     */
    private function filtrar(Builder $consulta, array $filtros): Builder
    {
        return $consulta
            // filled(), no una prueba de verdad: buscar «0» tiene que filtrar.
            ->when(filled($filtros['q'] ?? null), fn ($consulta) => $consulta->where('nombre_evento', 'like', '%'.$this->escaparLike($filtros['q']).'%'))
            ->when(filled($filtros['estado'] ?? null), fn ($consulta) => $consulta->where('id_estado_evento', $filtros['estado']))
            ->when(filled($filtros['tipo'] ?? null), fn ($consulta) => $consulta->where('id_tipo_evento', $filtros['tipo']));
    }

    /**
     * Los comodines del usuario se toman literales.
     */
    private function escaparLike(string $texto): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $texto);
    }
}
