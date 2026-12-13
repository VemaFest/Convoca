<?php

namespace App\Queries;

use App\Models\ComiteEvento;
use App\Models\Evento;
use App\Models\Participante;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de participantes (web y API). La organización la pone el Global Scope.
 *
 * Filtros: `q` (nombres, apellidos, nombre completo, identidad o correo), `sexo` y un rango `desde`–`hasta` sobre
 * la fecha de registro. Orden: por apellidos y nombres, con el id de desempate (RF-M2-05).
 */
class ParticipanteQuery
{
    /**
     * @param  array{q?: ?string, sexo?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Participante>
     */
    public function paginar(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->ordenarYPaginar($this->filtrar(Participante::query(), $filtros, 'created_at'), $porPagina);
    }

    /**
     * Los que se pueden inscribir en el evento: sin inscripción en él, contando las canceladas y las de la papelera
     * (RN-12).
     *
     * @param  array{q?: ?string, sexo?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Participante>
     */
    public function paginarSinComite(ComiteEvento $comite, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        // Con la papelera: a quien se quitó del comité se le restaura, no se le suma otra vez.
        $consulta = Participante::query()->whereDoesntHave('membresias', fn ($membresias) => $membresias->withTrashed()->where('id_comite', $comite->getKey()));

        return $this->ordenarYPaginar($this->filtrar($consulta, $filtros, 'created_at'), $porPagina);
    }

    public function paginarSinInscripcion(Evento $evento, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        $consulta = Participante::query()->whereDoesntHave('inscripciones', fn ($inscripciones) => $inscripciones->withTrashed()->where('id_evento', $evento->getKey()));

        return $this->ordenarYPaginar($this->filtrar($consulta, $filtros, 'created_at'), $porPagina);
    }

    /**
     * En la papelera el rango mide la fecha de eliminación.
     *
     * @param  array{q?: ?string, sexo?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Participante>
     */
    public function paginarPapelera(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->ordenarYPaginar($this->filtrar(Participante::onlyTrashed(), $filtros, 'deleted_at'), $porPagina);
    }

    /**
     * @param  Builder<Participante>  $consulta
     * @return LengthAwarePaginator<int, Participante>
     */
    private function ordenarYPaginar(Builder $consulta, int $porPagina): LengthAwarePaginator
    {
        return $consulta->orderBy('apellidos')->orderBy('nombres')->orderBy('id_participante')->paginate($porPagina)->withQueryString();
    }

    /**
     * @param  Builder<Participante>  $consulta
     * @param  array{q?: ?string, sexo?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return Builder<Participante>
     */
    private function filtrar(Builder $consulta, array $filtros, string $campoDeFecha): Builder
    {
        return $consulta
            // filled(), no una prueba de verdad: buscar «0» tiene que filtrar. Los comodines se toman literales.
            ->when(filled($filtros['q'] ?? null), function ($consulta) use ($filtros): void {
                $patron = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filtros['q']).'%';

                // Agrupado: sin el paréntesis, el `orWhere` se saltaría la organización y la papelera.
                $consulta->where(fn ($grupo) => $grupo
                    // El nombre completo cubre también «nombres» y «apellidos» sueltos.
                    ->whereRaw("CONCAT(nombres, ' ', apellidos) LIKE ?", [$patron])
                    ->orWhere('identidad', 'like', $patron)
                    ->orWhere('correo_electronico', 'like', $patron));
            })
            ->when(filled($filtros['sexo'] ?? null), fn ($consulta) => $consulta->where('id_sexo', $filtros['sexo']))
            ->when(filled($filtros['desde'] ?? null), fn ($consulta) => $consulta->whereDate($campoDeFecha, '>=', $filtros['desde']))
            ->when(filled($filtros['hasta'] ?? null), fn ($consulta) => $consulta->whereDate($campoDeFecha, '<=', $filtros['hasta']));
    }
}
