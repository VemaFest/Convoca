@extends('layouts.app')

@section('titulo', 'Eliminar '.$plan->nombre_plan)

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Eliminar «{{ $plan->nombre_plan }}»?</h1>
        <p class="mt-2 text-ink-muted">Pasa a la papelera y podés restaurarlo.</p>

        <form method="POST" action="{{ route('planes.destroy', $plan) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
            @csrf
            @method('DELETE')
            <a href="{{ route('planes.show', $plan) }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-danger">Eliminar</button>
        </form>
    </div>
@endsection
