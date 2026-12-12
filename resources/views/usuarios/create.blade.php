@extends('layouts.app')

@section('titulo', 'Nuevo usuario')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        Usuarios / <span aria-current="page">Nuevo usuario</span>
    </nav>
    <h1 class="text-2xl font-bold">Nuevo usuario</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <form method="POST" action="{{ route('usuarios.store') }}" class="card card-body mx-auto w-full max-w-form" novalidate>
        @csrf

        @include('usuarios._form')

        <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-border pt-5">
            <a href="{{ route('usuarios.index') }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-primary">Guardar usuario</button>
        </div>
    </form>
@endsection
