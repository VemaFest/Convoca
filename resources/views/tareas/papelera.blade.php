@extends('layouts.app')

@section('titulo', 'Papelera de tareas')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Papelera de tareas de {{ $comite->nombre_comite }}</h1>
        <a href="{{ route('comites.tareas.index', $comite) }}" class="btn btn-secondary">Volver a las tareas</a>
    </div>

    @include('tareas._filtros', ['region' => 'lista-tareas-papelera', 'limpiar' => route('comites.tareas.papelera', $comite)])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-tareas-papelera" class="card overflow-hidden">
        @include('tareas._tabla_papelera')
    </div>
@endsection
