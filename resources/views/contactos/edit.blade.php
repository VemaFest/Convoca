@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('participantes.contactos.update', [$participante, $contacto]), 'metodo' => 'PUT', 'cancelar' => route('participantes.contactos.index', $participante), 'boton' => 'Guardar cambios'];
@endphp

@section('titulo', 'Editar '.$contacto->nombre_contacto)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('participantes.index') }}">Participantes</a> / <a href="{{ route('participantes.contactos.index', $participante) }}">Contactos de {{ $participante->nombreCompleto() }}</a> / <span aria-current="page">Editar contacto</span>
    </nav>
    <h1 class="text-2xl font-bold">Editar contacto</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('contactos._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Editar contacto">
        @include('contactos._formulario', $formulario)
    </x-ui.dialogo>
@endsection
