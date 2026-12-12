@extends('layouts.app')

@section('titulo', 'Papelera de tipos de evento')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Papelera de tipos de evento</h1>
        <a href="{{ route('tipos-evento.index') }}" class="btn btn-secondary">Volver a tipos de evento</a>
    </div>

    @include('tipos-evento._filtros', ['region' => 'lista-tipos-evento-papelera', 'limpiar' => route('tipos-evento.papelera'), 'fecha' => 'Eliminado'])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-tipos-evento-papelera" class="card overflow-hidden">
        @include('tipos-evento._tabla_papelera')
    </div>
@endsection
