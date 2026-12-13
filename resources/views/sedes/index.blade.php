@extends('layouts.app')

@section('titulo', 'Sedes')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Sedes</h1>
        <div class="flex flex-wrap items-center gap-3">
            @can('viewTrash', App\Models\Sede::class)
                <a href="{{ route('sedes.papelera') }}" class="btn btn-secondary">Papelera</a>
            @endcan
            @can('create', App\Models\Sede::class)
                <a href="{{ route('sedes.create') }}" class="btn btn-primary" data-dialogo>Nueva sede</a>
            @endcan
        </div>
    </div>

    @include('sedes._filtros', ['region' => 'lista-sedes', 'limpiar' => route('sedes.index'), 'papelera' => false])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-sedes" class="card overflow-hidden">
        @include('sedes._tabla')
    </div>
@endsection
