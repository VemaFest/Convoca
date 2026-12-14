<?php

namespace App\Queries;

use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Participante;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Las consultas de inscripciones. El total pagado, el saldo y el estado de pago salen de
 * `vista_inscripciones_saldo` (CLAUDE.md §3.2), unida a una consulta del modelo para que el filtro de organización
 * se aplique.
 */
class InscripcionQuery
{
    /**
     * Las inscripciones de un evento (RF-M3-11), por fecha de inscripción y con el id de desempate: filtradas por
     * Lista de espera, ese es el orden de la cola (RF-M3-08).
     *
     * Filtros: `q` (nombre, identidad o correo del participante), `estado`, `pago` y `asistencia`.
     *
     * @param  array{q?: ?string, estado?: ?string, pago?: ?string, asistencia?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Inscripcion>
     */
    public function paginar(Evento $evento, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->delEvento($evento, $filtros)->paginate($porPagina)->withQueryString();
    }

    /**
     * La misma consulta, sin paginar: la usa también el informe exportable.
     *
     * @param  array{q?: ?string, estado?: ?string, pago?: ?string, asistencia?: ?string}  $filtros
     * @return Builder<Inscripcion>
     */
    public function delEvento(Evento $evento, array $filtros): Builder
    {
        return $this->filtrar($this->unirSaldo($evento->inscripciones()->getQuery()), $filtros)
            ->when(filled($filtros['pago'] ?? null), fn ($consulta) => $consulta->where('v.estado_pago', $filtros['pago']))
            // La vista de asistencia solo tiene Confirmadas: «Ausente» no incluye a quien no podía entrar.
            ->when(filled($filtros['asistencia'] ?? null), fn ($consulta) => $consulta->whereExists(fn ($existe) => $existe->from('vista_asistencia_evento as va')
                ->whereColumn('va.id_inscripcion', 'inscripciones.id_inscripcion')
                ->where('va.asistencia', $filtros['asistencia'])))
            ->with(['participante', 'estado'])
            ->orderBy('fecha_inscripcion')
            ->orderBy('inscripciones.id_inscripcion');
    }

    /**
     * Las inscripciones de un participante (RF-M2-06), por fecha del evento, la más reciente primero, con su
     * asistencia (nula si no está Confirmada).
     *
     * @param  array{q?: ?string, estado?: ?string}  $filtros  `q` busca en el nombre del evento
     * @return LengthAwarePaginator<int, Inscripcion>
     */
    public function historial(Participante $participante, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->unirSaldo($participante->inscripciones()->getQuery())
            ->join('eventos as e', 'e.id_evento', '=', 'inscripciones.id_evento')
            ->leftJoin('vista_asistencia_evento as va', 'va.id_inscripcion', '=', 'inscripciones.id_inscripcion')
            ->addSelect('va.asistencia as asistencia_texto', 'va.fecha_hora_entrada as hora_de_entrada')
            ->when(filled($filtros['q'] ?? null), function ($consulta) use ($filtros): void {
                $consulta->where('e.nombre_evento', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filtros['q']).'%');
            })
            ->when(filled($filtros['estado'] ?? null), fn ($consulta) => $consulta->where('id_estado_inscripcion', (int) $filtros['estado']))
            ->with(['evento', 'estado', 'participante'])
            ->orderByDesc('e.fecha_inicio')
            ->orderByDesc('inscripciones.id_inscripcion')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * En la papelera no hay saldo: la vista deja fuera lo borrado.
     *
     * @param  array{q?: ?string, estado?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Inscripcion>
     */
    public function paginarPapelera(Evento $evento, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar($evento->inscripciones()->getQuery()->onlyTrashed(), $filtros)
            ->with(['participante', 'estado'])
            ->orderBy('fecha_inscripcion')
            ->orderBy('inscripciones.id_inscripcion')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * @param  Builder<Inscripcion>  $consulta
     * @param  array{q?: ?string, estado?: ?string}  $filtros
     * @return Builder<Inscripcion>
     */
    private function filtrar(Builder $consulta, array $filtros): Builder
    {
        return $this->porParticipante($consulta, $filtros['q'] ?? null)
            ->when(filled($filtros['estado'] ?? null), fn ($consulta) => $consulta->where('id_estado_inscripcion', (int) $filtros['estado']));
    }

    /**
     * Las inscripciones cuyo participante coincide por nombre, identidad o correo.
     *
     * @param  Builder<Inscripcion>  $consulta
     * @return Builder<Inscripcion>
     */
    public function porParticipante(Builder $consulta, ?string $q): Builder
    {
        // filled(), no una prueba de verdad: buscar «0» tiene que filtrar. Los comodines se toman literales.
        return $consulta->when(filled($q), function ($consulta) use ($q): void {
            $patron = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';

            $consulta->whereHas('participante', fn ($participante) => $participante->where(fn ($grupo) => $grupo
                ->whereRaw("CONCAT(nombres, ' ', apellidos) LIKE ?", [$patron])
                ->orWhere('identidad', 'like', $patron)
                ->orWhere('correo_electronico', 'like', $patron)));
        });
    }

    /**
     * La inscripción con `total_pagado`, `saldo` y `estado_pago`.
     */
    public function conSaldo(Inscripcion $inscripcion): Inscripcion
    {
        return $this->unirSaldo(Inscripcion::query())->whereKey($inscripcion->getKey())->firstOrFail();
    }

    /**
     * @param  Builder<Inscripcion>  $consulta
     * @return Builder<Inscripcion>
     */
    private function unirSaldo(Builder $consulta): Builder
    {
        return $consulta->join('vista_inscripciones_saldo as v', 'v.id_inscripcion', '=', 'inscripciones.id_inscripcion')
            ->select('inscripciones.*', 'v.total_pagado', 'v.saldo', 'v.estado_pago');
    }
}
