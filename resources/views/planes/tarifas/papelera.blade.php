@extends('layouts.app')

@section('titulo', 'Papelera de tarifas de '.$plan->nombre_plan)
@section('tema', 'anden')

@section('contenido')
    @include('planes._encabezado', ['plan' => $plan, 'pestana' => 'tarifas'])

    {{-- Molde L3 dentro de la pestaña de tarifas: sin h1 propio. --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold">Papelera de tarifas</h2>
        <a href="{{ route('planes.tarifas.index', $plan) }}" class="btn btn-secondary">Volver a las tarifas</a>
    </div>

    @include('planes.tarifas._filtros', ['region' => 'lista-tarifas-papelera', 'limpiar' => route('planes.tarifas.papelera', $plan)])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-tarifas-papelera" class="card overflow-hidden">
        @include('planes.tarifas._tabla_papelera')
    </div>
@endsection
