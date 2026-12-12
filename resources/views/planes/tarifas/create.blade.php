@extends('layouts.app')

@section('titulo', 'Nueva tarifa de '.$plan->nombre_plan)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('planes.index') }}">Planes</a> /
        <a href="{{ route('planes.show', $plan) }}">{{ $plan->nombre_plan }}</a> /
        <a href="{{ route('planes.tarifas.index', $plan) }}">Tarifas</a> /
        <span aria-current="page">Nueva</span>
    </nav>
    <h1 class="text-2xl font-bold">Nueva tarifa</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    @if ($modalidades->isEmpty())
        <div class="card card-body mx-auto w-full max-w-xl">
            <p class="font-semibold">Este plan ya tiene una tarifa en cada modalidad de cobro.</p>
            <p class="mt-1 text-ink-muted">Las de la papelera cuentan: si falta alguna, restauralas desde ahí.</p>
            <a href="{{ route('planes.tarifas.index', $plan) }}" class="btn btn-secondary mt-4 self-start">Volver a las tarifas</a>
        </div>
    @else
        <form method="POST" action="{{ route('planes.tarifas.store', $plan) }}" class="card card-body mx-auto w-full max-w-xl" novalidate>
            @csrf

            @include('planes.tarifas._form')

            <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-border pt-5">
                <a href="{{ route('planes.tarifas.index', $plan) }}" class="btn btn-ghost">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar tarifa</button>
            </div>
        </form>
    @endif
@endsection
