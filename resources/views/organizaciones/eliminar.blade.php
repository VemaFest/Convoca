@extends('layouts.app')

@section('titulo', 'Eliminar '.$organizacion->nombre_organizacion)

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Eliminar «{{ $organizacion->nombre_organizacion }}»?</h1>
        <p class="mt-2 text-ink-muted">Pasa a la papelera y podés restaurarla. Su slug <strong>{{ $organizacion->slug }}</strong> queda reservado: no se puede dar a otra organización, para que los enlaces que ya circulan no lleven a otro lado.</p>

        <form method="POST" action="{{ route('organizaciones.destroy', $organizacion) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
            @csrf
            @method('DELETE')
            <a href="{{ route('organizaciones.index') }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-danger">Eliminar</button>
        </form>
    </div>
@endsection
