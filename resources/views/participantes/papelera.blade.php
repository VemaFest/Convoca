@extends('layouts.app')

@section('titulo', 'Papelera de participantes')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Papelera de participantes</h1>
        <a href="{{ route('participantes.index') }}" class="btn btn-secondary">Volver a participantes</a>
    </div>

    @include('participantes._filtros', ['region' => 'lista-participantes-papelera', 'limpiar' => route('participantes.papelera'), 'papelera' => true])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-participantes-papelera" class="card overflow-hidden">
        @include('participantes._tabla_papelera')
    </div>
@endsection
