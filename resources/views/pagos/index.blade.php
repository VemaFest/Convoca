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
        </div>
    </div>

    <form data-list-form data-region="lista-pagos" method="get" class="list-filters">
        <div class="filter-search">
            <label for="q" class="label">Buscar</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="80" placeholder="Referencia">
        </div>
        <div class="filter-item">
            <label for="metodo" class="label">Método</label>
            <select id="metodo" name="metodo" class="select">
                <option value="">Todos</option>
                @foreach ($metodos as $id => $nombre)
                    <option value="{{ $id }}" @selected(request('metodo') === (string) $id)>{{ $nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-item">
            <label for="desde" class="label">Desde</label>
            <input id="desde" type="date" name="desde" value="{{ request('desde') }}" class="input">
        </div>
        <div class="filter-item">
            <label for="hasta" class="label">Hasta</label>
            <input id="hasta" type="date" name="hasta" value="{{ request('hasta') }}" class="input">
        </div>
        <div class="filter-item-sm">
            <label for="per_page" class="label">Por página</label>
            <select id="per_page" name="per_page" class="select">
                @foreach (App\Http\Requests\Pago\IndexPagoRequest::POR_PAGINA as $opcion)
                    <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Aplicar</button>
        <a href="{{ route('inscripciones.pagos.index', $inscripcion) }}" class="btn btn-secondary">Limpiar</a>
    </form>

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-pagos" class="card overflow-hidden">
        @include('pagos._tabla')
    </div>
@endsection
