@extends('layouts.app')

@section('titulo', 'Tareas de '.$comite->nombre_comite)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.index') }}">Eventos</a> / <a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre_evento }}</a> / <a href="{{ route('eventos.comites.index', $evento) }}">Comités</a> / <span aria-current="page">Tareas</span>
    </nav>
    <h1 class="mb-4 text-2xl font-bold">{{ $comite->nombre_comite }}</h1>

    @include('comites._pestanas')

    <div class="mb-3 flex flex-wrap items-center justify-end gap-3">
        <h2 class="sr-only">Tareas</h2>
        @can('viewTrash', App\Models\TareaComite::class)
            <a href="{{ route('comites.tareas.papelera', $comite) }}" class="btn btn-secondary">Papelera</a>
        @endcan
        @can('create', App\Models\TareaComite::class)
            @unless ($evento->esSoloLectura())
                <a href="{{ route('comites.tareas.create', $comite) }}" class="btn btn-primary" data-dialogo>Nueva tarea</a>
            @endunless
        @endcan
    </div>

    @include('tareas._filtros', ['region' => 'lista-tareas', 'limpiar' => route('comites.tareas.index', $comite)])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-tareas" class="card overflow-hidden">
        @include('tareas._tabla')
    </div>
@endsection
