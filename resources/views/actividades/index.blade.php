@extends('layouts.app')

@section('titulo', 'Agenda de '.$evento->nombre_evento)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.index') }}">Eventos</a> / <a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre_evento }}</a> / <span aria-current="page">Agenda</span>
    </nav>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Agenda</h1>
        <div class="flex flex-wrap items-center gap-3">
            @can('viewTrash', App\Models\ActividadEvento::class)
                <a href="{{ route('eventos.actividades.papelera', $evento) }}" class="btn btn-secondary">Papelera</a>
            @endcan
            @can('create', App\Models\ActividadEvento::class)
                @unless ($evento->esSoloLectura())
                    <a href="{{ route('eventos.actividades.create', $evento) }}" class="btn btn-primary" data-dialogo>Nueva actividad</a>
                @endunless
            @endcan
        </div>
    </div>

    @include('actividades._filtros', ['region' => 'lista-actividades', 'limpiar' => route('eventos.actividades.index', $evento), 'papelera' => false])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-actividades" class="card overflow-hidden">
        @include('actividades._tabla')
    </div>
@endsection
