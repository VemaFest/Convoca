@extends('layouts.app')

@section('titulo', 'Tarifas de '.$plan->nombre_plan)
@section('tema', 'anden')

@section('contenido')
    @include('planes._encabezado', ['plan' => $plan, 'pestana' => 'tarifas'])

    {{-- Molde L2: un listado dentro de una pestaña, sin h1 propio. --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="cifra">Precio por modalidad de cobro</h2>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('planes.tarifas.papelera', $plan) }}" class="btn btn-secondary">Papelera</a>
            @can('create', App\Models\PlanTarifa::class)
                @if ($hayModalidadesLibres && ($tarifas->total() > 0 || request()->hasAny(['q', 'con_precio'])))
                    <a href="{{ route('planes.tarifas.create', $plan) }}" class="btn btn-primary" data-dialogo>Nueva tarifa</a>
                @endif
            @endcan
        </div>
    </div>

    @include('planes.tarifas._filtros', ['region' => 'lista-tarifas', 'limpiar' => route('planes.tarifas.index', $plan)])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-tarifas" class="card overflow-hidden">
        @include('planes.tarifas._tabla')
    </div>
@endsection
