@extends('layouts.app')

@section('titulo', 'Editar '.$organizacion->nombre_organizacion)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('organizaciones.index') }}">Organizaciones</a> /
        <span aria-current="page">{{ $organizacion->nombre_organizacion }}</span>
    </nav>
    <h1 class="text-2xl font-bold">Editar organización</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <form method="POST" action="{{ route('organizaciones.update', $organizacion) }}" enctype="multipart/form-data" class="card card-body mx-auto w-full max-w-form" novalidate>
        @csrf
        @method('PUT')

        @include('organizaciones._form')

        <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-border pt-5">
            <a href="{{ route('organizaciones.index') }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-primary">Guardar cambios</button>
        </div>
    </form>
@endsection
