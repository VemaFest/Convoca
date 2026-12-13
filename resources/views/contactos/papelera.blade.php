@extends('layouts.app')

@section('titulo', 'Papelera de contactos')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Papelera de contactos de {{ $participante->nombreCompleto() }}</h1>
        <a href="{{ route('participantes.contactos.index', $participante) }}" class="btn btn-secondary">Volver a los contactos</a>
    </div>

    @include('contactos._filtros', ['region' => 'lista-contactos-papelera', 'limpiar' => route('participantes.contactos.papelera', $participante), 'papelera' => true])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-contactos-papelera" class="card overflow-hidden">
        @include('contactos._tabla_papelera')
    </div>
@endsection
