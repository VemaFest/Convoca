@extends('layouts.app')

@section('titulo', 'Organizaciones')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Organizaciones</h1>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('organizaciones.papelera') }}" class="btn btn-secondary">Papelera</a>
            @can('create', App\Models\Organizacion::class)
                <a href="{{ route('organizaciones.create') }}" class="btn btn-primary" data-dialogo>Nueva organización</a>
            @endcan
        </div>
    </div>

    @include('organizaciones._filtros', ['region' => 'lista-organizaciones', 'limpiar' => route('organizaciones.index')])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-organizaciones" class="card overflow-hidden">
        @include('organizaciones._tabla')
    </div>
@endsection
