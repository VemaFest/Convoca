@extends('layouts.app')

@section('titulo', 'Inscribir en '.$evento->nombre_evento)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.index') }}">Eventos</a> / <a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre_evento }}</a> / <span aria-current="page">Inscribir</span>
    </nav>
    <h1 class="text-2xl font-bold">Inscribir participante</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Elegí a quién. No aparecen quienes ya tienen inscripción en este evento, aunque esté cancelada o en la papelera: esa se reactiva o se restaura.</p>

    @include('participantes._filtros', ['region' => 'lista-candidatos', 'limpiar' => route('eventos.inscripciones.create', $evento), 'papelera' => false])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-candidatos" class="card overflow-hidden">
        @include('inscripciones._candidatos')
    </div>
@endsection
