@extends('layouts.app')

@section('titulo', 'Papelera de planes')
@section('tema', 'anden')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Papelera de planes</h1>
        <a href="{{ route('planes.index') }}" class="btn btn-secondary">Volver a planes</a>
    </div>

    @include('planes._filtros', ['region' => 'lista-planes-papelera', 'limpiar' => route('planes.papelera')])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-planes-papelera" class="card overflow-hidden">
        @include('planes._tabla_papelera')
    </div>
@endsection
