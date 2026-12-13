@extends('layouts.app')

@section('titulo', 'Mis tareas')

@section('contenido')
    <h1 class="mb-6 text-2xl font-bold">Mis tareas</h1>

    @include('tareas._filtros', ['region' => 'lista-mis-tareas', 'limpiar' => route('mis-tareas')])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-mis-tareas" class="card overflow-hidden">
        @include('tareas._tabla')
    </div>
@endsection
