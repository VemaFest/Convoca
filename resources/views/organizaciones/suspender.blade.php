@extends('layouts.app')

@section('titulo', 'Suspender '.$organizacion->nombre_organizacion)

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Suspender «{{ $organizacion->nombre_organizacion }}»?</h1>
        <p class="mt-2 text-ink-muted">Sus usuarios no podrán entrar y su portal público dejará de mostrarse. Los datos se conservan y podés activarla de nuevo cuando quieras.</p>

        <form method="POST" action="{{ route('organizaciones.estado', $organizacion) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
            @csrf
            @method('PATCH')
            <input type="hidden" name="activa" value="0">
            <a href="{{ route('organizaciones.index') }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-danger">Suspender</button>
        </form>
    </div>
@endsection
