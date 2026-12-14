@extends('layouts.app')

@section('titulo', 'Planes')
@section('tema', 'anden')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Planes</h1>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('planes.papelera') }}" class="btn btn-secondary">Papelera</a>
            @can('create', App\Models\Plan::class)
                <a href="{{ route('planes.create') }}" class="btn btn-primary" data-dialogo>Nuevo plan</a>
            @endcan
        </div>
    </div>

    @include('planes._filtros', ['region' => 'lista-planes', 'limpiar' => route('planes.index')])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-planes" class="card overflow-hidden">
        @include('planes._tabla')
    </div>
@endsection
