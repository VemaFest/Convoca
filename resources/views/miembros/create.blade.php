@extends('layouts.app')

@section('titulo', 'Sumar al comité '.$comite->nombre_comite)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.comites.index', $comite->evento) }}">Comités de {{ $comite->evento->nombre_evento }}</a> / <a href="{{ route('comites.show', $comite) }}">{{ $comite->nombre_comite }}</a> / <span aria-current="page">Sumar</span>
    </nav>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Sumar al equipo</h1>
            <p class="mt-1 text-meta text-ink-muted">Podés agregar varias personas seguidas. No aparecen quienes ya están en el comité o en su papelera.</p>
        </div>
        <a href="{{ route('comites.show', $comite) }}" class="btn btn-secondary">Volver al comité</a>
    </div>

    <x-ui.error-summary />

    @include('participantes._filtros', ['region' => 'lista-candidatos', 'limpiar' => route('comites.miembros.create', $comite), 'papelera' => false])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-candidatos" class="card overflow-hidden">
        @include('miembros._candidatos')
    </div>
@endsection
