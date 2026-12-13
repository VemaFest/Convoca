@extends('layouts.app')

@section('titulo', 'Tipos de evento')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Tipos de evento</h1>
        <div class="flex flex-wrap items-center gap-3">
            @can('viewTrash', App\Models\TipoEvento::class)
                <a href="{{ route('tipos-evento.papelera') }}" class="btn btn-secondary">Papelera</a>
            @endcan
            @can('create', App\Models\TipoEvento::class)
                <a href="{{ route('tipos-evento.create') }}" class="btn btn-primary" data-dialogo>Nuevo tipo</a>
            @endcan
        </div>
    </div>

    @include('tipos-evento._filtros', ['region' => 'lista-tipos-evento', 'limpiar' => route('tipos-evento.index'), 'fecha' => 'Creado'])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-tipos-evento" class="card overflow-hidden">
        @include('tipos-evento._tabla')
    </div>
@endsection
