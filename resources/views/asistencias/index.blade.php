@extends('layouts.app')

@section('titulo', 'Asistencia de '.$evento->nombre_evento)

@section('contenido')
    {{-- Quien solo registra entradas no ve el evento: para esa persona quedan las migas de siempre. --}}
    @can('view', $evento)
        @include('eventos._encabezado', ['evento' => $evento, 'pestana' => 'inscripciones'])
        @php($titulo = 'h2')
    @else
        <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
            <a href="{{ route('registro-entrada.index') }}">Registro de entrada</a> / <span aria-current="page">Asistencia</span>
        </nav>
        @php($titulo = 'h1')
    @endcan
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <{{ $titulo }} class="{{ $titulo === 'h1' ? 'text-2xl' : 'text-xl' }} font-bold">Asistencia</{{ $titulo }}>
            @cannot('view', $evento)
                <p class="mt-1 text-meta text-ink-muted">{{ $evento->nombre_evento }}</p>
            @endcannot
            <p class="mt-1 text-meta text-ink-muted">
                Presentes: {{ $totales['presentes'] }} · Ausentes: {{ $totales['confirmadas'] - $totales['presentes'] }} · Confirmadas: {{ $totales['confirmadas'] }}
            </p>
        </div>
        @can('create', App\Models\AsistenciaEvento::class)
            <a href="{{ route('registro-entrada.show', $evento) }}" class="btn btn-primary">Registrar entrada</a>
        @endcan
    </div>

    @include('asistencias._filtros', ['limpiar' => route('eventos.asistencia', $evento)])

    <div data-list-region id="lista-asistencia" class="card overflow-hidden">
        @include('asistencias._tabla')
    </div>
@endsection
