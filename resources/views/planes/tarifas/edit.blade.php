@extends('layouts.app')

@section('titulo', 'Editar tarifa de '.$plan->nombre_plan)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('planes.index') }}">Planes</a> /
        <a href="{{ route('planes.show', $plan) }}">{{ $plan->nombre_plan }}</a> /
        <a href="{{ route('planes.tarifas.index', $plan) }}">Tarifas</a> /
        <span aria-current="page">Editar</span>
    </nav>
    <h1 class="text-2xl font-bold">Editar tarifa</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Plan «{{ $plan->nombre_plan }}».</p>

    <x-ui.error-summary />

    <form method="POST" action="{{ route('planes.tarifas.update', [$plan, $tarifa]) }}" class="card card-body mx-auto w-full max-w-xl" novalidate>
        @csrf
        @method('PUT')

        @include('planes.tarifas._form')

        <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-border pt-5">
            <a href="{{ route('planes.tarifas.index', $plan) }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-primary">Guardar cambios</button>
        </div>
    </form>
@endsection
