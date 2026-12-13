@extends('layouts.app')

@section('titulo', 'Papelera del equipo')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Papelera del equipo de {{ $comite->nombre_comite }}</h1>
        <a href="{{ route('comites.show', $comite) }}" class="btn btn-secondary">Volver al comité</a>
    </div>

    @include('miembros._filtros', ['region' => 'lista-miembros-papelera', 'limpiar' => route('comites.miembros.papelera', $comite)])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-miembros-papelera" class="card overflow-hidden">
        @include('miembros._tabla_papelera')
    </div>
@endsection
