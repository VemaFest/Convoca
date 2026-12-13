@extends('layouts.app')

@section('titulo', 'Papelera de la agenda')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Papelera de la agenda de {{ $evento->nombre_evento }}</h1>
        <a href="{{ route('eventos.actividades.index', $evento) }}" class="btn btn-secondary">Volver a la agenda</a>
    </div>

    @include('actividades._filtros', ['region' => 'lista-actividades-papelera', 'limpiar' => route('eventos.actividades.papelera', $evento), 'papelera' => true])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-actividades-papelera" class="card overflow-hidden">
        @include('actividades._tabla_papelera')
    </div>
@endsection
