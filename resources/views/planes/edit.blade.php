@extends('layouts.app')

@section('titulo', 'Editar '.$plan->nombre_plan)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('planes.index') }}">Planes</a> /
        <a href="{{ route('planes.show', $plan) }}">{{ $plan->nombre_plan }}</a> /
        <span aria-current="page">Editar</span>
    </nav>
    <h1 class="text-2xl font-bold">Editar plan</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <form method="POST" action="{{ route('planes.update', $plan) }}" class="card card-body mx-auto w-full max-w-form" novalidate>
        @csrf
        @method('PUT')

        @include('planes._form')

        <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-border pt-5">
            <a href="{{ route('planes.show', $plan) }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-primary">Guardar cambios</button>
        </div>
    </form>
@endsection
