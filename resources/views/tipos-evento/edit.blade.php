@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('tipos-evento.update', $tipo), 'metodo' => 'PUT', 'cancelar' => route('tipos-evento.index'), 'boton' => 'Guardar cambios'];
@endphp

@section('titulo', 'Editar '.$tipo->nombre_tipo_evento)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('tipos-evento.index') }}">Tipos de evento</a> / <span aria-current="page">Editar</span>
    </nav>
    <h1 class="text-2xl font-bold">Editar tipo de evento</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('tipos-evento._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Editar tipo de evento">
        @include('tipos-evento._formulario', $formulario)
    </x-ui.dialogo>
@endsection
