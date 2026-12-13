@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('participantes.update', $participante), 'metodo' => 'PUT', 'cancelar' => route('participantes.index'), 'boton' => 'Guardar cambios'];
@endphp

@section('titulo', 'Editar '.$participante->nombreCompleto())

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('participantes.index') }}">Participantes</a> / <span aria-current="page">Editar</span>
    </nav>
    <h1 class="text-2xl font-bold">Editar participante</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('participantes._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Editar participante">
        @include('participantes._formulario', $formulario)
    </x-ui.dialogo>
@endsection
