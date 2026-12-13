<?php

namespace App\Queries;

use App\Models\ComiteEvento;
use App\Models\EstadoTarea;
use App\Models\TareaComite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Las tareas de un comité, compartidas por la web y la API.
 *
 * Filtros: `q` (título o descripción), `estado` y `vencidas`.
 *
 * Es el tablero del comité (RF-M5-09): salen agrupadas por estado y, dentro de cada uno, por fecha límite, con las
 * que no tienen al final.
 */
class TareaQuery
{
    /**
     * @param  array{q?: ?string, estado?: ?int, vencidas?: ?bool}  $filtros
     * @return LengthAwarePaginator<int, TareaComite>
     */
    public function paginar(ComiteEvento $comite, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->pagina($comite->tareas()->getQuery(), $filtros, $porPagina);
    }

    /**
     * @param  array{q?: ?string, estado?: ?int, vencidas?: ?bool}  $filtros
     * @return LengthAwarePaginator<int, TareaComite>
     */
    public function paginarPapelera(ComiteEvento $comite, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->pagina($comite->tareas()->onlyTrashed()->getQuery(), $filtros, $porPagina);
    }

    /**
     * Las tareas a cargo de un participante, en todos sus comités (RF-M5-08). Sin participante no hay ninguna.
     *
     * @param  array{q?: ?string, estado?: ?int, vencidas?: ?bool}  $filtros
     * @return LengthAwarePaginator<int, TareaComite>
     */
    public function paginarDe(?int $idParticipante, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        $consulta = TareaComite::query()->whereHas('responsable', fn ($miembro) => $miembro->where('id_participante', $idParticipante ?? 0));

        return $this->pagina($consulta, $filtros, $porPagina);
    }

    /**
     * @param  Builder<TareaComite>  $consulta
     * @param  array{q?: ?string, estado?: ?int, vencidas?: ?bool}  $filtros
     * @return LengthAwarePaginator<int, TareaComite>
     */
    private function pagina(Builder $consulta, array $filtros, int $porPagina): LengthAwarePaginator
    {
        return $this->filtrar($consulta, $filtros)
            ->orderBy('id_estado_tarea')
            ->orderByRaw('fecha_limite is null')
            ->orderBy('fecha_limite')
            ->orderBy('id_tarea')
            ->with(['responsable.participante', 'estado', 'comite.evento.estado'])
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * @param  Builder<TareaComite>  $consulta
     * @param  array{q?: ?string, estado?: ?int, vencidas?: ?bool}  $filtros
     * @return Builder<TareaComite>
     */
    private function filtrar(Builder $consulta, array $filtros): Builder
    {
        $consulta
            ->when(($filtros['estado'] ?? null) !== null, fn ($consulta) => $consulta->where('id_estado_tarea', $filtros['estado']))
            // La misma regla que TareaComite::estaVencida().
            ->when($filtros['vencidas'] ?? false, fn ($consulta) => $consulta
                ->where('fecha_limite', '<', today()->toDateString())
                ->whereNotIn('id_estado_tarea', EstadoTarea::CERRADOS));

        // filled(), no una prueba de verdad: buscar «0» tiene que filtrar. Los comodines se toman literales.
        return $consulta->when(filled($filtros['q'] ?? null), function ($consulta) use ($filtros): void {
            $patron = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filtros['q']).'%';

            $consulta->where(fn ($grupo) => $grupo->where('titulo', 'like', $patron)->orWhere('descripcion', 'like', $patron));
        });
    }
}
