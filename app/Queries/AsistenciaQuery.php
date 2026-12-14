<?php

namespace App\Queries;

use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Presentes y ausentes salen de `vista_asistencia_evento` (CLAUDE.md §3.2), unida a una consulta del modelo para que
 * el filtro de organización se aplique.
 */
class AsistenciaQuery
{
    public function __construct(private InscripcionQuery $inscripciones) {}

    /**
     * Las Confirmadas del evento con `asistencia_texto` (RF-M4-09), en orden de inscripción.
     *
     * @param  array{q?: ?string, asistencia?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Inscripcion>
     */
    public function paginar(Evento $evento, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->delEvento($evento, $filtros)->paginate($porPagina)->withQueryString();
    }

    /**
     * La misma consulta, sin paginar: la usa también el informe exportable.
     *
     * @param  array{q?: ?string, asistencia?: ?string}  $filtros
     * @return Builder<Inscripcion>
     */
    public function delEvento(Evento $evento, array $filtros): Builder
    {
        $consulta = $evento->inscripciones()->getQuery()
            ->join('vista_asistencia_evento as v', 'v.id_inscripcion', '=', 'inscripciones.id_inscripcion')
            ->select('inscripciones.*', 'v.asistencia as asistencia_texto');

        return $this->inscripciones->porParticipante($consulta, $filtros['q'] ?? null)
            ->when(filled($filtros['asistencia'] ?? null), fn ($consulta) => $consulta->where('v.asistencia', $filtros['asistencia']))
            ->with(['participante', 'asistencia.registrador'])
            ->orderBy('inscripciones.id_inscripcion');
    }

    /**
     * Las Confirmadas de los eventos que registran entrada, por nombre o identidad (RF-M4-11).
     *
     * @param  array{q: string, id_evento?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Inscripcion>
     */
    public function buscar(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        $consulta = Inscripcion::query()
            ->whereHas('evento', fn ($evento) => $evento->whereIn('id_estado_evento', RegistroEntradaQuery::ESTADOS))
            ->where('id_estado_inscripcion', EstadoInscripcion::CONFIRMADA)
            ->when(filled($filtros['id_evento'] ?? null), fn ($consulta) => $consulta->where('id_evento', (int) $filtros['id_evento']));

        return $this->inscripciones->porParticipante($consulta, $filtros['q'])
            ->with(['participante', 'asistencia.registrador'])
            ->orderBy('id_inscripcion')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * Ingresos frente a inscripciones Confirmadas (RF-M4-10).
     *
     * @return array{presentes: int, confirmadas: int}
     */
    public function totales(Evento $evento): array
    {
        $fila = Evento::query()
            ->join('vista_asistencia_evento as v', 'v.id_evento', '=', 'eventos.id_evento')
            ->whereKey($evento->getKey())
            ->toBase()
            ->selectRaw('COUNT(*) as confirmadas, COUNT(v.fecha_hora_entrada) as presentes')
            ->first();

        return ['presentes' => (int) $fila->presentes, 'confirmadas' => (int) $fila->confirmadas];
    }
}
