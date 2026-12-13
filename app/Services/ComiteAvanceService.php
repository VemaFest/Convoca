<?php

namespace App\Services;

use App\Models\ComiteEvento;
use App\Models\EstadoTarea;
use App\Models\Evento;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * El avance de cada comité de un evento (RF-M5-10), compartido por la web y la API. Las tareas de la papelera no
 * cuentan. «Pendientes» son las que quedan por hacer: Pendiente y En proceso. El total incluye las canceladas.
 *
 * Filtros: `q` (nombre del comité) y `vencidas` (solo los que tienen alguna).
 */
class ComiteAvanceService
{
    /**
     * @param  array{q?: ?string, vencidas?: ?bool}  $filtros
     * @return LengthAwarePaginator<int, ComiteEvento>
     */
    public function paginar(Evento $evento, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $evento->comites()
            // filled(), no una prueba de verdad: buscar «0» tiene que filtrar. Los comodines se toman literales.
            ->when(filled($filtros['q'] ?? null), fn ($consulta) => $consulta
                ->where('nombre_comite', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filtros['q']).'%'))
            ->when($filtros['vencidas'] ?? false, fn ($consulta) => $consulta->whereHas('tareas', fn ($tareas) => $tareas->vencidas()))
            ->withCount([
                'tareas as total',
                'tareas as completadas' => fn ($tareas) => $tareas->where('id_estado_tarea', EstadoTarea::COMPLETADA),
                'tareas as pendientes' => fn ($tareas) => $tareas->whereNotIn('id_estado_tarea', EstadoTarea::CERRADOS),
                'tareas as vencidas' => fn ($tareas) => $tareas->vencidas(),
            ])
            ->orderBy('id_comite')
            ->paginate($porPagina)
            ->withQueryString();
    }
}
