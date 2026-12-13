@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('eventos.actividades.update', [$evento, $actividad]), 'metodo' => 'PUT', 'cancelar' => route('eventos.actividades.index', $evento), 'boton' => 'Guardar cambios'];
@endphp

@section('titulo', 'Editar '.$actividad->titulo)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.index') }}">Eventos</a> / <a href="{{ route('eventos.actividades.index', $evento) }}">Agenda de {{ $evento->nombre_evento }}</a> / <span aria-current="page">Editar</span>
    </nav>
    <h1 class="text-2xl font-bold">Editar actividad</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('actividades._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Editar actividad">
        @include('actividades._formulario', $formulario)
    </x-ui.dialogo>
@endsection
