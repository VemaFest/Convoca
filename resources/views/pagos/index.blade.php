@extends('layouts.app')

@section('titulo', 'Pagos de '.$inscripcion->participante->nombreCompleto())

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.inscripciones.index', $inscripcion->evento) }}">Inscripciones</a> / <a href="{{ route('inscripciones.show', $inscripcion) }}">{{ $inscripcion->participante->nombreCompleto() }}</a> / <span aria-current="page">Pagos</span>
    </nav>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Pagos de {{ $inscripcion->participante->nombreCompleto() }}</h1>
            <p class="mt-1 text-meta text-ink-muted">
                {{ $inscripcion->evento->nombre_evento }} · Monto L {{ number_format((float) $inscripcion->monto, 2) }} · Pagado L {{ number_format((float) $inscripcion->total_pagado, 2) }} · Saldo L {{ number_format((float) $inscripcion->saldo, 2) }}
                <x-ui.badge :tono="config('convoca.tonos.estado_pago.'.$inscripcion->estado_pago, 'neutral')">{{ $inscripcion->estado_pago }}</x-ui.badge>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            @can('create', App\Models\Pago::class)
                @if ($cobrable)
                    <a href="{{ route('inscripciones.pagos.create', $inscripcion) }}" class="btn btn-primary">Registrar pago</a>
                @endif
            @endcan
            @can('viewTrash', App\Models\Pago::class)
                <a href="{{ route('inscripciones.pagos.papelera', $inscripcion) }}" class="btn btn-secondary">Papelera</a>
            @endcan
        </div>
    </div>

    @include('pagos._filtros', ['region' => 'lista-pagos', 'limpiar' => route('inscripciones.pagos.index', $inscripcion)])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-pagos" class="card overflow-hidden">
        @include('pagos._tabla')
    </div>
@endsection
