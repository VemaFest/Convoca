@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('eventos.store'), 'metodo' => 'POST', 'cancelar' => route('eventos.index'), 'boton' => 'Guardar evento'];
@endphp

@section('titulo', 'Nuevo evento')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.index') }}">Eventos</a> / <span aria-current="page">Nuevo evento</span>
    </nav>
    <h1 class="text-2xl font-bold">Nuevo evento</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('eventos._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Nuevo evento">
        @include('eventos._formulario', $formulario)
    </x-ui.dialogo>
@endsection
