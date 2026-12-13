@extends('layouts.app')

@section('titulo', 'Papelera de sedes')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Papelera de sedes</h1>
        <a href="{{ route('sedes.index') }}" class="btn btn-secondary">Volver a sedes</a>
    </div>

    @include('sedes._filtros', ['region' => 'lista-sedes-papelera', 'limpiar' => route('sedes.papelera'), 'papelera' => true])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-sedes-papelera" class="card overflow-hidden">
        @include('sedes._tabla_papelera')
    </div>
@endsection
