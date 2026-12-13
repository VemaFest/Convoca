@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('participantes.contactos.store', $participante), 'metodo' => 'POST', 'cancelar' => route('participantes.contactos.index', $participante), 'boton' => 'Guardar contacto'];
@endphp

@section('titulo', 'Nuevo contacto')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('participantes.index') }}">Participantes</a> / <a href="{{ route('participantes.contactos.index', $participante) }}">Contactos de {{ $participante->nombreCompleto() }}</a> / <span aria-current="page">Nuevo contacto</span>
    </nav>
    <h1 class="text-2xl font-bold">Nuevo contacto</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('contactos._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Nuevo contacto">
        @include('contactos._formulario', $formulario)
    </x-ui.dialogo>
@endsection
