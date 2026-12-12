@extends('layouts.app')

@section('titulo', 'Nuevo tipo de evento')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('tipos-evento.index') }}">Tipos de evento</a> / <span aria-current="page">Nuevo tipo</span>
    </nav>
    <h1 class="text-2xl font-bold">Nuevo tipo de evento</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <form method="POST" action="{{ route('tipos-evento.store') }}" class="card card-body mx-auto w-full max-w-xl" novalidate>
        @csrf

        @include('tipos-evento._form')

        <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-border pt-5">
            <a href="{{ route('tipos-evento.index') }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-primary">Guardar tipo</button>
        </div>
    </form>
@endsection
