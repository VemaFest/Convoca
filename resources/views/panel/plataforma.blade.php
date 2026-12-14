@extends('layouts.app')

@section('titulo', 'Panel de la plataforma')

@section('contenido')
    <h1 class="mb-6 text-2xl font-bold">Hola, {{ auth()->user()->name }}</h1>

    <div class="mb-5 grid gap-5 sm:grid-cols-3">
        <a href="{{ route('organizaciones.index') }}" class="card card-body card-featured no-underline">
            <p class="kpi-label">Organizaciones activas</p>
            <p class="kpi-value">{{ $activas }}</p>
            <p class="kpi-sub">de {{ $organizaciones->count() }} registradas</p>
        </a>
        <div class="card card-body">
            <p class="kpi-label">Eventos</p>
            <p class="kpi-value">{{ $eventos }}</p>
            <p class="kpi-sub">en todas las organizaciones</p>
        </div>
        <div class="card card-body">
            <p class="kpi-label">Participantes</p>
            <p class="kpi-value">{{ $participantes }}</p>
            <p class="kpi-sub">en todas las organizaciones</p>
        </div>
    </div>

    <section class="card card-body mb-5" aria-labelledby="por-vencer">
        <h2 id="por-vencer" class="section-title">Planes por vencer</h2>
        @forelse ($porVencer as $organizacion)
            <a href="{{ route('organizaciones.index', ['q' => $organizacion->nombre_organizacion]) }}" class="slot mt-2"><span class="font-semibold">{{ $organizacion->fecha_vencimiento->format('d/m/Y') }}</span> {{ $organizacion->nombre_organizacion }}</a>
        @empty
            <p class="cell-empty">Ninguna está por vencer.</p>
        @endforelse
    </section>

    <section class="card card-body" aria-labelledby="por-organizacion">
        <h2 id="por-organizacion" class="section-title">Por organización</h2>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th scope="col">Organización</th><th scope="col">Estado</th><th scope="col">Eventos</th><th scope="col">Participantes</th></tr></thead>
                <tbody>
                    @forelse ($organizaciones as $organizacion)
                        <tr>
                            <td><a href="{{ route('organizaciones.index', ['q' => $organizacion->nombre_organizacion]) }}">{{ $organizacion->nombre_organizacion }}</a></td>
                            <td><x-ui.badge :tono="$organizacion->tonoEstado()">{{ $organizacion->estado() }}</x-ui.badge></td>
                            <td>{{ $organizacion->eventos_count }}</td>
                            <td>{{ $organizacion->participantes_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="cell-empty">Todavía no hay organizaciones.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
