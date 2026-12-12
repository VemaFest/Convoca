@extends('layouts.app')

@section('titulo', 'Nuevo plan')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        Planes / <span aria-current="page">Nuevo plan</span>
    </nav>
    <h1 class="text-2xl font-bold">Nuevo plan</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <form method="POST" action="{{ route('planes.store') }}" class="card card-body mx-auto w-full max-w-form" novalidate>
        @csrf

        @include('planes._form')

        <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-border pt-5">
            <a href="{{ route('inicio') }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-primary">Guardar plan</button>
        </div>
    </form>
@endsection
