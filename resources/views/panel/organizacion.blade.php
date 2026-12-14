@extends('layouts.app')

@section('titulo', 'Panel')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Hola, {{ auth()->user()->name }}</h1>
            <p class="mt-1 text-ink-muted">
                @if ($evento)
                    Evento en curso: <a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre_evento }}</a> · {{ $evento->fecha_inicio->format('d/m') }} al {{ $evento->fecha_fin->format('d/m/Y') }}
                @elseif ($proximo)
                    Próximo evento: <a href="{{ route('eventos.show', $proximo) }}">{{ $proximo->nombre_evento }}</a> · {{ $proximo->fecha_inicio->format('d/m/Y') }}
                @else
                    No hay eventos en curso ni programados.
                @endif
            </p>
            @if ($enCurso->count() > 1)
                <p class="mt-2 flex flex-wrap gap-3 text-meta">
                    @foreach ($enCurso as $otro)
                        <a href="{{ route('inicio', ['evento' => $otro->getKey()]) }}" @if ($otro->is($evento)) aria-current="true" @endif>{{ $otro->nombre_evento }}</a>
                    @endforeach
                </p>
            @endif
        </div>
        @can('create', App\Models\Evento::class)
            <a href="{{ route('eventos.create') }}" class="btn btn-primary" data-dialogo>Nuevo evento</a>
        @endcan
    </div>

    <div class="flex flex-col gap-5 xl:flex-row xl:items-start">
        <div class="flex min-w-0 flex-1 flex-col gap-5">
            <div class="grid gap-5 sm:grid-cols-3">
                @if ($evento)
                    <a href="{{ route('eventos.show', $evento) }}" class="card card-body card-featured no-underline">
                        <p class="kpi-label">Entradas registradas</p>
                        <p class="kpi-value">{{ $entradas['presentes'] }} / {{ $entradas['confirmadas'] }}</p>
                        <p class="kpi-sub">confirmados</p>
                    </a>
                @else
                    <a href="{{ $proximo ? route('eventos.show', $proximo) : route('eventos.index') }}" class="card card-body card-featured no-underline">
                        <p class="kpi-label">Próximo evento</p>
                        @if ($proximo)
                            <p class="kpi-value">{{ $proximo->inscritos_confirmados }} / {{ $proximo->cupo ?? '∞' }}</p>
                            <p class="kpi-sub">confirmados · en {{ (int) today()->diffInDays($proximo->fecha_inicio->copy()->startOfDay()) }} días</p>
                        @else
                            <p class="kpi-value">—</p>
                            <p class="kpi-sub">sin fecha todavía</p>
                        @endif
                    </a>
                @endif
                <a href="{{ route('eventos.index') }}" class="card card-body no-underline">
                    <p class="kpi-label">Inscritos del mes</p>
                    <p class="kpi-value">{{ $inscripcionesDelMes }}</p>
                    <p class="kpi-sub">cupo de eventos abiertos: {{ $cupoAbierto }}</p>
                </a>
                <a href="{{ route('eventos.index') }}" class="card card-body no-underline">
                    <p class="kpi-label">Pagos al día</p>
                    <p class="kpi-value">{{ $pagos['total'] === 0 ? '—' : (int) round($pagos['al_dia'] * 100 / $pagos['total']).' %' }}</p>
                    <p class="kpi-sub">{{ $pagos['con_saldo'] }} con saldo pendiente</p>
                </a>
            </div>

            <x-grafica.linea :serie="$porDia" titulo="Inscripciones de los últimos 30 días" id="por-dia" />
            <x-grafica.estados :estados="$estados" />

            <section class="card card-body" aria-labelledby="resumen">
                <h2 id="resumen" class="section-title">Resumen</h2>
                <dl class="field-grid">
                    <div><dt class="label">Participantes registrados</dt><dd><a href="{{ route('participantes.index') }}">{{ $participantes }}</a></dd></div>
                    <div><dt class="label">Total recaudado</dt><dd>L {{ number_format((float) $recaudado, 2) }}</dd></div>
                    <div><dt class="label">Por cobrar</dt><dd>L {{ number_format((float) $pagos['por_cobrar'], 2) }}</dd></div>
                </dl>
            </section>

            <section class="card card-body" aria-labelledby="por-estado">
                <h2 id="por-estado" class="section-title">Eventos por estado</h2>
                <ul class="flex flex-wrap gap-3">
                    @foreach ($eventosPorEstado as $estado)
                        <li><a href="{{ route('eventos.index', ['estado' => $estado['id']]) }}" class="slot"><x-ui.badge :tono="config('convoca.tonos.estado_evento.'.$estado['id'])">{{ $estado['nombre'] }}</x-ui.badge> <strong>{{ $estado['total'] }}</strong></a></li>
                    @endforeach
                </ul>
            </section>

            <section class="card card-body" aria-labelledby="proximos">
                <h2 id="proximos" class="section-title">Próximos eventos</h2>
                @forelse ($proximos as $siguiente)
                    <a href="{{ route('eventos.show', $siguiente) }}" class="slot mt-2"><span class="font-semibold">{{ $siguiente->fecha_inicio->format('d/m/Y') }}</span> {{ $siguiente->nombre_evento }}</a>
                @empty
                    <p class="cell-empty">No hay eventos programados.</p>
                @endforelse
            </section>
        </div>

        <aside class="card card-body w-full xl:w-80" aria-labelledby="columna">
            @if ($evento)
                <h2 id="columna" class="section-title">Agenda</h2>
                @forelse ($actividades as $actividad)
                    <a href="{{ route('eventos.actividades.index', $evento) }}" class="slot mt-2 {{ $actividad->fecha_hora_fin->isPast() ? 'slot-past' : ($actividad->fecha_hora_inicio->isPast() ? 'slot-now' : '') }}">
                        <span class="font-semibold">{{ $actividad->fecha_hora_inicio->format('d/m H:i') }}</span>
                        <span>{{ $actividad->titulo }}</span>
                        @if ($actividad->fecha_hora_inicio->isPast() && $actividad->fecha_hora_fin->isFuture())
                            <x-ui.badge tono="info">Ahora</x-ui.badge>
                        @endif
                    </a>
                @empty
                    <p class="cell-empty">El evento no tiene actividades.</p>
                @endforelse
            @else
                <h2 id="columna" class="section-title">Tareas de comités</h2>
                @forelse ($tareas->groupBy(fn ($tarea) => $tarea->estaVencida() ? 'Vencidas' : ($tarea->fecha_limite?->lte(today()->addWeek()) ? 'Esta semana' : 'Más adelante')) as $grupo => $delGrupo)
                    <h3 class="label mt-3 {{ $grupo === 'Vencidas' ? 'text-danger-fg' : '' }}">{{ $grupo }}</h3>
                    @foreach ($delGrupo as $tarea)
                        <a href="{{ route('comites.tareas.index', $tarea->comite) }}" class="slot mt-2">
                            <span class="min-w-0 flex-1">{{ $tarea->titulo }}</span>
                            <span class="text-ink-subtle">{{ $tarea->responsable?->participante->nombreCompleto() ?? 'Sin asignar' }}</span>
                        </a>
                    @endforeach
                @empty
                    <p class="cell-empty">No hay tareas abiertas.</p>
                @endforelse
            @endif
        </aside>
    </div>
@endsection
