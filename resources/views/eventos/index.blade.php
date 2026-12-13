@extends('layouts.app')

@section('titulo', 'Eventos')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Eventos</h1>
        <div class="flex flex-wrap items-center gap-3">
            @can('viewTrash', App\Models\Evento::class)
                <a href="{{ route('eventos.papelera') }}" class="btn btn-secondary">Papelera</a>
            @endcan
            @can('create', App\Models\Evento::class)
                <a href="{{ route('eventos.create') }}" class="btn btn-primary" data-dialogo>Nuevo evento</a>
            @endcan
        </div>
    </div>

    @include('eventos._filtros', ['region' => 'lista-eventos', 'limpiar' => route('eventos.index'), 'papelera' => false])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-eventos" class="card overflow-hidden">
        @include('eventos._tabla')
    </div>
@endsection
