@extends('layouts.app')

@section('titulo', 'Papelera de comités')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Papelera de comités de {{ $evento->nombre_evento }}</h1>
        <a href="{{ route('eventos.comites.index', $evento) }}" class="btn btn-secondary">Volver a los comités</a>
    </div>

    @include('comites._filtros', ['region' => 'lista-comites-papelera', 'limpiar' => route('eventos.comites.papelera', $evento), 'papelera' => true])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-comites-papelera" class="card overflow-hidden">
        @include('comites._tabla_papelera')
    </div>
@endsection
