@extends('layouts.app')

@section('titulo', 'Pagos anulados')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Pagos anulados de {{ $inscripcion->participante->nombreCompleto() }}</h1>
        <a href="{{ route('inscripciones.pagos.index', $inscripcion) }}" class="btn btn-secondary">Volver a los pagos</a>
    </div>

    @include('pagos._filtros', ['region' => 'lista-pagos-papelera', 'limpiar' => route('inscripciones.pagos.papelera', $inscripcion)])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-pagos-papelera" class="card overflow-hidden">
        @include('pagos._tabla_papelera')
    </div>
@endsection
