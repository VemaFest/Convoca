@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('tareas.update', $tarea), 'metodo' => 'PUT', 'cancelar' => route('comites.tareas.index', $comite), 'boton' => 'Guardar cambios'];
@endphp

@section('titulo', 'Editar tarea')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('comites.show', $comite) }}">{{ $comite->nombre_comite }}</a> / <a href="{{ route('comites.tareas.index', $comite) }}">Tareas</a> / <span aria-current="page">Editar tarea</span>
    </nav>
    <h1 class="text-2xl font-bold">Editar tarea</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('tareas._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Editar tarea">
        @include('tareas._formulario', $formulario)
    </x-ui.dialogo>
@endsection
