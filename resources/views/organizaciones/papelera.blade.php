@extends('layouts.app')

@section('titulo', 'Papelera de organizaciones')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Papelera de organizaciones</h1>
        <a href="{{ route('organizaciones.index') }}" class="btn btn-secondary">Volver a organizaciones</a>
    </div>

    @include('organizaciones._filtros', ['region' => 'lista-organizaciones-papelera', 'limpiar' => route('organizaciones.papelera')])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-organizaciones-papelera" class="card overflow-hidden">
        @include('organizaciones._tabla_papelera')
    </div>
@endsection
