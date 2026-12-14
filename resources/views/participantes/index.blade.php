@extends('layouts.app')

@section('titulo', 'Participantes')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Participantes</h1>
        <div class="flex flex-wrap items-center gap-3">
            @can('viewTrash', App\Models\Participante::class)
                <a href="{{ route('participantes.papelera') }}" class="btn btn-secondary">Papelera</a>
            @endcan
            @can('importar', App\Models\Participante::class)
                <a href="{{ route('participantes.importar') }}" class="btn btn-secondary">Importar</a>
            @endcan
            @can('create', App\Models\Participante::class)
                <a href="{{ route('participantes.create') }}" class="btn btn-primary" data-dialogo>Nuevo participante</a>
            @endcan
        </div>
    </div>

    @include('participantes._filtros', ['region' => 'lista-participantes', 'limpiar' => route('participantes.index'), 'papelera' => false])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-participantes" class="card overflow-hidden">
        @include('participantes._tabla')
    </div>
@endsection
