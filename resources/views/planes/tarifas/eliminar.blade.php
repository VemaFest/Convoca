@extends('layouts.app')

@section('titulo', 'Eliminar tarifa de '.$plan->nombre_plan)

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Eliminar la tarifa «{{ $tarifa->modalidad->nombre_modalidad }}»?</h1>
        <p class="mt-2 text-ink-muted">Del plan «{{ $plan->nombre_plan }}». Pasa a la papelera y podés restaurarla.</p>

        <form method="POST" action="{{ route('planes.tarifas.destroy', [$plan, $tarifa]) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
            @csrf
            @method('DELETE')
            <a href="{{ route('planes.tarifas.index', $plan) }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-danger">Eliminar</button>
        </form>
    </div>
@endsection
