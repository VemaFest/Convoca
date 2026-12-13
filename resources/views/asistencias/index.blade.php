@extends('layouts.app')

@section('titulo', 'Asistencia de '.$evento->nombre_evento)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('registro-entrada.index') }}">Registro de entrada</a> / <span aria-current="page">Asistencia</span>
    </nav>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Asistencia</h1>
            <p class="mt-1 text-meta text-ink-muted">{{ $evento->nombre_evento }}</p>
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
