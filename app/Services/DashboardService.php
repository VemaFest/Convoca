<?php

namespace App\Services;

use App\Models\ActividadEvento;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\EstadoTarea;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\TareaComite;
use App\Queries\AsistenciaQuery;
use App\Queries\EstadisticaQuery;
use App\Support\Inquilino;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Las cifras de los paneles. Todo lo derivado sale de las vistas (CLAUDE.md §3.2), unidas a una consulta del modelo
 * para que el filtro de organización se aplique, y el dinero se suma en SQL (§3.7).
 */
class DashboardService
{
    /** Los eventos que están pasando o por pasar: ni borradores ni terminados. */
    private const VIGENTES = [EstadoEvento::ABIERTO, EstadoEvento::CERRADO];

    public function __construct(private AsistenciaQuery $asistencia, private EstadisticaQuery $estadisticas) {}

    /**
     * El panel de la organización (RF-M8-01).
     *
     * @return array<string, mixed>
     */
    public function organizacion(?int $eventoElegido = null): array
    {
        $hoy = today()->toDateString();

        // Si hay dos a la vez se muestra el que empezó primero, salvo que se elija otro (diseno.md §4.10).
        $enCurso = Evento::query()->whereIn('id_estado_evento', self::VIGENTES)
            ->whereDate('fecha_inicio', '<=', $hoy)->whereDate('fecha_fin', '>=', $hoy)
            ->orderBy('fecha_inicio')->orderBy('id_evento')->get();
        $elegido = $enCurso->firstWhere('id_evento', $eventoElegido) ?? $enCurso->first();

        $proximos = Evento::query()->whereIn('id_estado_evento', self::VIGENTES)
            ->whereDate('fecha_inicio', '>', $hoy)
            ->orderBy('fecha_inicio')->orderBy('id_evento')->limit(5)->get();
        $proximos->load('sede');
        $elegido?->load('sede');

        return [
            'enCurso' => $enCurso,
            'evento' => $elegido,
            'entradas' => $elegido === null ? null : $this->asistencia->totales($elegido),
            'proximos' => $proximos,
            'proximo' => $elegido === null ? $this->conCupo($proximos->first()) : null,
            'confirmadosPorEvento' => $this->conResumen(Evento::query()->whereKey($proximos->modelKeys()))
                ->toBase()->pluck('r.inscritos_confirmados', 'eventos.id_evento'),
            'eventosPorEstado' => $this->eventosPorEstado(),
            'participantes' => Participante::query()->count(),
            'inscripcionesDelMes' => Inscripcion::query()
                ->whereBetween('fecha_inscripcion', [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()])
                ->where('id_estado_inscripcion', '!=', EstadoInscripcion::CANCELADA)
                ->count(),
            'cupoAbierto' => (int) Evento::query()->where('id_estado_evento', EstadoEvento::ABIERTO)->sum('cupo'),
            'recaudado' => (string) $this->conResumen(Evento::query())->sum('r.total_pagado'),
            'pagos' => $this->pagos(),
            'actividades' => $elegido === null ? collect() : ActividadEvento::query()->where('id_evento', $elegido->getKey())
                ->orderBy('fecha_hora_inicio')->orderBy('id_actividad')->get(),
            'tareas' => $elegido === null ? $this->tareasAbiertas() : collect(),
            'porDia' => $this->estadisticas->porDia(null, today()->subDays(29), today()),
            'estados' => $this->estadisticas->porEstado(null),
        ];
    }

    /**
     * El panel de un evento (RF-M8-02).
     *
     * @return array<string, mixed>
     */
    public function evento(Evento $evento): array
    {
        $resumen = $this->conResumen(Evento::query()->whereKey($evento->getKey()))
            ->toBase()->first(['r.inscritos_confirmados', 'r.cupos_disponibles', 'r.total_pagado']);
        $entradas = $this->asistencia->totales($evento);

        return [
            'evento' => $evento,
            'confirmadas' => (int) $resumen->inscritos_confirmados,
            'disponibles' => $resumen->cupos_disponibles === null ? null : (int) $resumen->cupos_disponibles,
            'pagado' => (string) $resumen->total_pagado,
            'pagos' => $this->pagos($evento),
            'entradas' => $entradas,
            // Sin confirmados no hay porcentaje: no es lo mismo que 0 %.
            'asistencia' => $entradas['confirmadas'] === 0 ? null : (int) round($entradas['presentes'] * 100 / $entradas['confirmadas']),
            'porDia' => $this->porDiaDelEvento($evento),
            'estados' => $this->estadisticas->porEstado($evento),
            'porSexo' => $this->estadisticas->porSexo($evento),
            'porEdad' => $this->estadisticas->porEdad($evento),
        ];
    }

    /**
     * El panel de la plataforma (RF-M8-11). Cuenta a través de las organizaciones: solo lo abre un Superadministrador.
     *
     * @return array<string, mixed>
     */
    public function plataforma(): array
    {
        return Inquilino::entreOrganizaciones(function (): array {
            $organizaciones = Organizacion::query()->withCount(['eventos', 'participantes'])
                ->orderBy('nombre_organizacion')->orderBy('id_organizacion')->get();

            return [
                'organizaciones' => $organizaciones,
                'activas' => $organizaciones->filter(fn (Organizacion $o): bool => $o->permiteAcceso())->count(),
                'porVencer' => $organizaciones->filter(fn (Organizacion $o): bool => $o->estado() === 'Plan por vencer')
                    ->sortBy('fecha_vencimiento')->values(),
                'vencidas' => $organizaciones->filter(fn (Organizacion $o): bool => $o->estado() === 'Vencida')
                    ->sortBy('fecha_vencimiento')->values(),
                'eventos' => (int) $organizaciones->sum('eventos_count'),
                'participantes' => (int) $organizaciones->sum('participantes_count'),
            ];
        });
    }

    /**
     * Desde la primera inscripción hasta la última, 90 días como máximo: más no se lee en la gráfica.
     *
     * @return array<string, int>
     */
    private function porDiaDelEvento(Evento $evento): array
    {
        $puntas = Inscripcion::query()->where('id_evento', $evento->getKey())
            ->where('id_estado_inscripcion', '!=', EstadoInscripcion::CANCELADA)
            ->toBase()->selectRaw('MIN(fecha_inscripcion) as desde, MAX(fecha_inscripcion) as hasta')->first();

        if ($puntas->desde === null) {
            return [];
        }

        $hasta = Carbon::parse($puntas->hasta);

        return $this->estadisticas->porDia($evento, Carbon::parse($puntas->desde)->max($hasta->copy()->subDays(89)), $hasta);
    }

    /**
     * @return Collection<int, array{id: int, nombre: string, total: int}>
     */
    private function eventosPorEstado(): Collection
    {
        $totales = Evento::query()->selectRaw('id_estado_evento, COUNT(*) as total')->groupBy('id_estado_evento')
            ->toBase()->pluck('total', 'id_estado_evento');

        return EstadoEvento::query()->orderBy('id_estado_evento')->get()->toBase()->map(fn (EstadoEvento $estado): array => [
            'id' => (int) $estado->getKey(),
            'nombre' => $estado->nombre_estado_evento,
            'total' => (int) ($totales[$estado->getKey()] ?? 0),
        ]);
    }

    /**
     * @param  Builder<Evento>  $consulta
     * @return Builder<Evento>
     */
    private function conResumen(Builder $consulta): Builder
    {
        return $consulta->join('vista_eventos_resumen as r', 'r.id_evento', '=', 'eventos.id_evento');
    }

    private function conCupo(?Evento $evento): ?Evento
    {
        return $evento === null ? null : $this->conResumen(Evento::query()->whereKey($evento->getKey()))
            ->select('eventos.*', 'r.inscritos_confirmados')->first();
    }

    /**
     * El estado de pago de las inscripciones vivas: de un evento, o de todos menos los cancelados.
     *
     * @return array{total: int, al_dia: int, con_saldo: int, por_cobrar: string}
     */
    private function pagos(?Evento $deEvento = null): array
    {
        $fila = Inscripcion::query()
            ->join('vista_inscripciones_saldo as s', 's.id_inscripcion', '=', 'inscripciones.id_inscripcion')
            ->whereIn('id_estado_inscripcion', [EstadoInscripcion::PENDIENTE, EstadoInscripcion::CONFIRMADA])
            ->when($deEvento === null,
                fn (Builder $consulta) => $consulta->whereHas('evento', fn (Builder $evento) => $evento->where('id_estado_evento', '!=', EstadoEvento::CANCELADO)),
                fn (Builder $consulta) => $consulta->where('inscripciones.id_evento', $deEvento->getKey()))
            ->toBase()
            ->selectRaw("COUNT(*) as total, SUM(s.estado_pago IN ('Pagado', 'Sin costo')) as al_dia, SUM(s.saldo > 0) as con_saldo, COALESCE(SUM(GREATEST(s.saldo, 0)), 0) as por_cobrar")
            ->first();

        return [
            'total' => (int) $fila->total,
            'al_dia' => (int) $fila->al_dia,
            'con_saldo' => (int) $fila->con_saldo,
            'por_cobrar' => (string) $fila->por_cobrar,
        ];
    }

    /**
     * @return Collection<int, TareaComite>
     */
    private function tareasAbiertas(): Collection
    {
        return TareaComite::query()
            ->whereNotIn('id_estado_tarea', EstadoTarea::CERRADOS)
            ->whereHas('comite.evento', fn (Builder $evento) => $evento->whereNotIn('id_estado_evento', EstadoEvento::TERMINALES))
            ->with(['comite', 'responsable.participante'])
            // Sin fecha límite van al final.
            ->orderByRaw('fecha_limite IS NULL')->orderBy('fecha_limite')->orderBy('id_tarea')
            ->limit(10)->get();
    }
}
