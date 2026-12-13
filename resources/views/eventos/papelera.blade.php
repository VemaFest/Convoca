@extends('layouts.app')

@section('titulo', 'Papelera de eventos')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Papelera de eventos</h1>
        <a href="{{ route('eventos.index') }}" class="btn btn-secondary">Volver a eventos</a>
    </div>

    @include('eventos._filtros', ['region' => 'lista-eventos-papelera', 'limpiar' => route('eventos.papelera'), 'papelera' => true])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-eventos-papelera" class="card overflow-hidden">
        @include('eventos._tabla_papelera')
    </div>
@endsection
