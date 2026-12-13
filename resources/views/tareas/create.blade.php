@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('comites.tareas.store', $comite), 'metodo' => 'POST', 'cancelar' => route('comites.tareas.index', $comite), 'boton' => 'Guardar tarea'];
@endphp

@section('titulo', 'Nueva tarea')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('comites.show', $comite) }}">{{ $comite->nombre_comite }}</a> / <a href="{{ route('comites.tareas.index', $comite) }}">Tareas</a> / <span aria-current="page">Nueva tarea</span>
    </nav>
    <h1 class="text-2xl font-bold">Nueva tarea</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('tareas._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Nueva tarea">
        @include('tareas._formulario', $formulario)
    </x-ui.dialogo>
@endsection
