<?php

namespace App\Queries;

use App\Models\ComiteMiembro;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Participante;
use App\Services\GafetePdfService;
use Illuminate\Database\Eloquent\Builder;

/**
 * De quiénes se imprimen gafetes en un evento (RF-M7-03 y 04), por apellido y nombre: es el orden en que se
 * reparten. El saldo sale de la vista (CLAUDE.md §3.2).
 */
class GafeteQuery
{
    /** «Todas» son las que pueden llevar gafete: nunca las canceladas ni las de lista de espera. */
    public const FILTROS = [
        'confirmadas' => 'Solo confirmadas',
        'todas' => 'Confirmadas y pendientes',
        'sin_saldo' => 'Sin saldo pendiente',
    ];

    /**
     * A quiénes se les imprime el gafete de recepción (RF-M7-10): los inscritos que dice el filtro y, aunque no
     * estén inscritos, todos los de un comité del evento.
     *
     * @return Builder<Participante>
     */
    public function personas(Evento $evento, string $filtro): Builder
    {
        return Participante::query()
            ->where(fn (Builder $quienes) => $quienes
                ->whereIn('id_participante', $this->delEvento($evento, $filtro)->reorder()->select('inscripciones.id_participante'))
                ->orWhereIn('id_participante', $this->miembros($evento)->select('id_participante')))
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->orderBy('id_participante');
    }

    /**
     * Las membresías vigentes en los comités del evento.
     *
     * @return Builder<ComiteMiembro>
     */
    public function miembros(Evento $evento): Builder
    {
        return ComiteMiembro::query()->whereHas('comite', fn (Builder $comite) => $comite->where('id_evento', $evento->getKey()));
    }

    /**
     * @return Builder<Inscripcion>
     */
    public function delEvento(Evento $evento, string $filtro): Builder
    {
        return $evento->inscripciones()->getQuery()
            ->join('participantes as p', 'p.id_participante', '=', 'inscripciones.id_participante')
            ->select('inscripciones.*')
            ->whereIn('id_estado_inscripcion', GafetePdfService::ESTADOS)
            ->when($filtro === 'confirmadas', fn ($consulta) => $consulta->where('id_estado_inscripcion', EstadoInscripcion::CONFIRMADA))
            ->when($filtro === 'sin_saldo', fn ($consulta) => $consulta->whereExists(fn ($existe) => $existe->from('vista_inscripciones_saldo as v')
                ->whereColumn('v.id_inscripcion', 'inscripciones.id_inscripcion')
                ->where('v.saldo', '<=', 0)))
            ->orderBy('p.apellidos')
            ->orderBy('p.nombres')
            ->orderBy('inscripciones.id_inscripcion');
    }
}
