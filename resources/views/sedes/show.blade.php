@extends('layouts.app')

@section('titulo', $sede->nombre_sede)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('sedes.index') }}">Sedes</a> / <span aria-current="page">Detalle</span>
    </nav>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">{{ $sede->nombre_sede }}</h1>
        <div class="flex flex-wrap items-center gap-3">
            @can('update', $sede)
                <a href="{{ route('sedes.edit', $sede) }}" class="btn btn-secondary" data-dialogo>Editar</a>
            @endcan
        </div>
    </div>

    <section class="card card-body w-full max-w-form" aria-labelledby="datos-sede">
        <h2 id="datos-sede" class="section-title">Datos de la sede</h2>

        <dl class="field-grid">
            <div class="field-wide">
                <dt class="label">Dirección</dt>
                <dd class="{{ $sede->direccion === null ? 'cell-empty' : '' }}">{{ $sede->direccion ?? 'Sin dirección' }}</dd>
            </div>
            <div class="field-wide">
                <dt class="label">Coordenadas (latitud, longitud)</dt>
                @if ($sede->urlDelMapa() === null)
                    <dd class="cell-empty">Sin coordenadas</dd>
                @else
                    {{-- Como texto, para poder copiarlas; el mapa es un enlace, no un servicio cargado dentro del panel. --}}
                    <dd>{{ $sede->latitud }}, {{ $sede->longitud }}</dd>
                    <dd class="mt-1"><a href="{{ $sede->urlDelMapa() }}" class="btn-link" target="_blank" rel="noopener">Ver en el mapa<span class="sr-only"> (se abre en otra pestaña)</span></a></dd>
                @endif
            </div>
        </dl>
    </section>
@endsection
