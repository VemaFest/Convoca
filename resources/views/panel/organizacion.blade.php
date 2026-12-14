@extends('layouts.app')

@section('titulo', 'Panel')
@section('tema', 'anden')

@php
    $organizacion = App\Support\Inquilino::actuandoComo() ?? auth()->user()->organizacion;
    $puedeCrear = auth()->user()->can('create', App\Models\Evento::class);
    $puedeRegistrar = auth()->user()->can('viewAny', App\Models\AsistenciaEvento::class);
    $dinero = fn (string $monto): string => 'L '.number_format((float) $monto, 2);
    $inscritas = array_sum($estados);
@endphp

@section('contenido')
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div class="min-w-0">
            <h1 class="break-words font-bold">{{ $organizacion?->nombre_organizacion ?? 'Panel' }}</h1>
            <p class="text-ink-muted">Hoy es {{ today()->format('d/m/Y') }}</p>
        </div>
        {{-- Una sola acción primaria: durante un evento es registrar la entrada (va en la banda). --}}
        @if ($puedeCrear && ($evento || $proximo))
            <a href="{{ route('eventos.create') }}" class="btn {{ $evento ? 'btn-secondary' : 'btn-primary' }}" data-dialogo>Nuevo evento</a>
        @endif
    </div>

    {{-- La salida: lo que está pasando o lo que viene. --}}
    @if ($evento)
        <section class="salida mb-4" aria-label="Evento en curso">
            <div class="min-w-0 flex-[1_1_16rem]">
                <p class="titulo-salida"><a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre_evento }}</a></p>
                <p class="font-semibold">En curso ahora · termina {{ $evento->fecha_fin->format('d/m H:i') }}</p>
                <p>{{ $evento->sede?->nombre_sede ?? 'Sede por definir' }}</p>
            </div>
            <div>
                <p class="font-semibold">Entradas registradas</p>
                <p class="hora">{{ $entradas['presentes'] }}/{{ $entradas['confirmadas'] }}</p>
                <p>de los confirmados</p>
            </div>
            @if ($puedeRegistrar)
                <a href="{{ route('registro-entrada.show', $evento) }}" class="btn btn-primary w-full sm:w-auto">Registrar entradas</a>
            @endif
        </section>
        @if ($enCurso->count() > 1)
            <p class="mb-4 flex flex-wrap items-center gap-2">
                <span class="text-ink-muted">También en curso:</span>
                @foreach ($enCurso as $otro)
                    <a href="{{ route('inicio', ['evento' => $otro->getKey()]) }}" class="btn btn-sm {{ $otro->is($evento) ? 'btn-primary' : 'btn-secondary' }}" @if ($otro->is($evento)) aria-current="true" @endif>{{ $otro->nombre_evento }}</a>
                @endforeach
            </p>
        @endif
    @elseif ($proximo)
        @php($dias = (int) today()->diffInDays($proximo->fecha_inicio->copy()->startOfDay()))
        <section class="salida mb-4" aria-label="Próximo evento">
            <div>
                <p class="font-semibold">Próximo evento · en {{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}</p>
                <p class="hora">{{ $proximo->fecha_inicio->format('d/m') }}</p>
            </div>
            <div class="min-w-0 flex-[1_1_16rem]">
                <p class="titulo-salida break-words"><a href="{{ route('eventos.show', $proximo) }}">{{ $proximo->nombre_evento }}</a></p>
                <p>{{ $proximos->first()->sede?->nombre_sede ?? 'Sede por definir' }} · {{ $proximo->fecha_inicio->format('H:i') }}</p>
            </div>
            <div class="sm:text-right">
                <p class="hora">{{ $proximo->inscritos_confirmados }}/{{ $proximo->cupo ?? '∞' }}</p>
                <p>confirmados</p>
            </div>
        </section>
    @else
        <section class="salida salida-quieta mb-4" aria-label="Sin eventos programados">
            <div class="min-w-0 flex-[1_1_16rem]">
                <p class="titulo-salida">No hay eventos programados</p>
                <p class="text-ink-muted">Creá uno y abrí sus inscripciones: acá vas a ver cuánto falta y cuántos van confirmados.</p>
            </div>
            @if ($puedeCrear)
                <a href="{{ route('eventos.create') }}" class="btn btn-primary" data-dialogo>Crear un evento</a>
            @endif
        </section>
    @endif

    <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="flex min-w-0 flex-col gap-4">
            <section class="card card-body" aria-labelledby="proximos">
                <h2 id="proximos" class="section-title">Próximos eventos</h2>
                @if ($proximos->isEmpty())
                    <p class="text-ink-muted">Ningún evento abierto o cerrado con fecha futura. Los borradores aparecen cuando los abrís, en <a href="{{ route('eventos.index') }}">Eventos</a>.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <caption class="sr-only">Próximos eventos</caption>
                            <thead>
                                <tr>
                                    <th scope="col" class="hidden sm:table-cell">Fecha</th>
                                    <th scope="col">Evento</th>
                                    <th scope="col" class="hidden md:table-cell">Sede</th>
                                    <th scope="col" class="num">Confirmados</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($proximos as $siguiente)
                                    <tr>
                                        <td class="cifra hidden whitespace-nowrap sm:table-cell">{{ $siguiente->fecha_inicio->format('d/m') }}</td>
                                        <td><div class="cell-title"><a href="{{ route('eventos.show', $siguiente) }}">{{ $siguiente->nombre_evento }}</a></div><div class="cell-sub"><span class="sm:hidden">{{ $siguiente->fecha_inicio->format('d/m') }} · </span>{{ $siguiente->fecha_inicio->format('H:i') }} · {{ $siguiente->fecha_inicio->format('Y') }}</div></td>
                                        <td class="hidden md:table-cell {{ $siguiente->sede ? '' : 'cell-empty' }}">{{ $siguiente->sede?->nombre_sede ?? 'Por definir' }}</td>
                                        <td class="num">{{ $confirmadosPorEvento[$siguiente->getKey()] ?? 0 }}/{{ $siguiente->cupo ?? '∞' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                <ul class="mt-3 flex flex-wrap items-center gap-2 border-t border-border pt-3" aria-label="Eventos por estado">
                    @foreach ($eventosPorEstado->where('total', '>', 0) as $estado)
                        <li><a href="{{ route('eventos.index', ['estado' => $estado['id']]) }}" class="btn btn-sm btn-ghost"><x-ui.badge :tono="config('convoca.tonos.estado_evento.'.$estado['id'])">{{ $estado['nombre'] }}</x-ui.badge> <strong>{{ $estado['total'] }}</strong></a></li>
                    @endforeach
                    <li class="ml-auto"><a href="{{ route('eventos.index') }}" class="btn-link">Todos los eventos</a></li>
                </ul>
            </section>

            <x-grafica.dias :serie="$porDia" titulo="Inscripciones de los últimos 30 días" id="por-dia" />
        </div>

        <div class="flex min-w-0 flex-col gap-4">
            <section class="card card-body" aria-labelledby="resumen">
                <h2 id="resumen" class="section-title">Resumen</h2>
                <p class="text-ink-muted">Por cobrar</p>
                <p class="hora">{{ $dinero($pagos['por_cobrar']) }}</p>
                <p class="text-meta text-ink-muted">{{ $pagos['con_saldo'] === 1 ? '1 inscripción con saldo' : $pagos['con_saldo'].' inscripciones con saldo' }}</p>
                <dl class="mt-3">
                    <div class="dato"><dt>Recaudado</dt><dd>{{ $dinero($recaudado) }}</dd></div>
                    <div class="dato"><dt>Inscritos este mes</dt><dd>{{ $inscripcionesDelMes }}</dd></div>
                    <div class="dato"><dt>Cupo de eventos abiertos</dt><dd>{{ $cupoAbierto }}</dd></div>
                    <div class="dato"><dt><a href="{{ route('participantes.index') }}">Participantes registrados</a></dt><dd>{{ $participantes }}</dd></div>
                </dl>
            </section>

            <section class="card card-body" aria-labelledby="estados">
                <h2 id="estados" class="section-title">Inscripciones</h2>
                @if ($inscritas === 0)
                    <p class="text-ink-muted">Todavía no hay. Se cargan desde cada evento o llegan del portal público.</p>
                @else
                    @php($clases = ['Confirmadas' => 'fill-success-fg', 'Pendientes' => 'serie-pendiente', 'Lista de espera' => 'serie-espera'])
                    @php($x = 0)
                    <svg viewBox="0 0 100 8" preserveAspectRatio="none" class="h-3 w-full" aria-hidden="true">
                        @foreach ($estados as $nombre => $cantidad)
                            @php($ancho = round($cantidad * 100 / $inscritas, 2))
                            <rect class="{{ $clases[$nombre] }}" x="{{ $x }}" width="{{ max(0, $ancho - 0.6) }}" height="8" />
                            @php($x += $ancho)
                        @endforeach
                    </svg>
                    <dl class="mt-2">
                        @foreach ($estados as $nombre => $cantidad)
                            <div class="dato"><dt class="flex items-center gap-2"><svg viewBox="0 0 8 8" class="size-3" aria-hidden="true"><rect class="{{ $clases[$nombre] }}" width="8" height="8" /></svg>{{ $nombre }}</dt><dd>{{ $cantidad }}</dd></div>
                        @endforeach
                    </dl>
                @endif
            </section>

            <section class="card card-body" aria-labelledby="columna">
                @if ($evento)
                    <h2 id="columna" class="section-title">Agenda</h2>
                    @forelse ($actividades as $actividad)
                        <a href="{{ route('eventos.actividades.index', $evento) }}" class="slot mt-2 {{ $actividad->fecha_hora_fin->isPast() ? 'slot-past' : ($actividad->fecha_hora_inicio->isPast() ? 'slot-now' : '') }}">
                            <span class="cifra">{{ $actividad->fecha_hora_inicio->format('H:i') }}</span>
                            <span class="min-w-0 flex-1">{{ $actividad->titulo }} <span class="text-ink-subtle">{{ $actividad->fecha_hora_inicio->format('d/m') }}</span></span>
                            @if ($actividad->fecha_hora_inicio->isPast() && $actividad->fecha_hora_fin->isFuture())
                                <x-ui.badge tono="info">Ahora</x-ui.badge>
                            @endif
                        </a>
                    @empty
                        <p class="text-ink-muted">Sin actividades. <a href="{{ route('eventos.actividades.index', $evento) }}">Armá la agenda del evento</a>.</p>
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
                        <p class="text-ink-muted">No hay tareas abiertas. Se crean dentro de cada comité de un evento.</p>
                    @endforelse
                @endif
            </section>
        </div>
    </div>
@endsection
