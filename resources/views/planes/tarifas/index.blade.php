@extends('layouts.app')

@section('titulo', 'Tarifas de '.$plan->nombre_plan)

@section('contenido')
    @include('planes._encabezado', ['plan' => $plan, 'pestana' => 'tarifas'])

    {{-- Molde L2: un listado dentro de una pestaña, sin h1 propio. --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold">Tarifas por modalidad de cobro</h2>
        @can('create', App\Models\PlanTarifa::class)
            @if ($hayModalidadesLibres)
                <a href="{{ route('planes.tarifas.create', $plan) }}" class="btn btn-primary">Nueva tarifa</a>
            @endif
        @endcan
    </div>

    @include('planes.tarifas._filtros', ['region' => 'lista-tarifas', 'limpiar' => route('planes.tarifas.index', $plan)])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-tarifas" class="card overflow-hidden">
        @include('planes.tarifas._tabla')
    </div>
@endsection
