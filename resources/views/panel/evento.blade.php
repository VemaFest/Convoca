@extends('layouts.app')

@section('titulo', 'Panel · '.$evento->nombre_evento)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.index') }}">Eventos</a> / <a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre_evento }}</a> / <span aria-current="page">Panel</span>
    </nav>
    <h1 class="mb-6 text-2xl font-bold">Panel de {{ $evento->nombre_evento }}</h1>

    <div class="mb-5 grid gap-5 sm:grid-cols-3">
        <a href="{{ route('eventos.inscripciones.index', $evento) }}" class="card card-body card-featured no-underline">
            <p class="kpi-label">Inscripciones confirmadas</p>
            <p class="kpi-value">{{ $confirmadas }} / {{ $evento->cupo ?? '∞' }}</p>
            <p class="kpi-sub">{{ $disponibles === null ? 'sin límite de cupo' : $disponibles.' cupos disponibles' }}</p>
        </a>
        <a href="{{ route('eventos.inscripciones.index', $evento) }}" class="card card-body no-underline">
            <p class="kpi-label">Total pagado</p>
            <p class="kpi-value">L {{ number_format((float) $pagado, 2) }}</p>
            <p class="kpi-sub">por cobrar: L {{ number_format((float) $pagos['por_cobrar'], 2) }} · {{ $pagos['con_saldo'] }} con saldo</p>
        </a>
        <div class="card card-body">
            <p class="kpi-label">Asistencia</p>
            <p class="kpi-value">{{ $asistencia === null ? '—' : $asistencia.' %' }}</p>
            <p class="kpi-sub">{{ $entradas['presentes'] }} de {{ $entradas['confirmadas'] }} confirmados</p>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        <div class="lg:col-span-2">
            <x-grafica.linea :serie="$porDia" titulo="Inscripciones por fecha" id="por-dia" />
        </div>
        <x-grafica.estados :estados="$estados" />
        <x-grafica.barras :filas="['Entraron' => $entradas['presentes'], 'Faltan' => $entradas['confirmadas'] - $entradas['presentes']]" titulo="Asistencia de los confirmados" id="asistencia" />
        <x-grafica.barras :filas="$porSexo" titulo="Por sexo" id="por-sexo" />
        <x-grafica.barras :filas="$porEdad" titulo="Por edad" id="por-edad" />
    </div>
@endsection
