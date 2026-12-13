@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('eventos.update', $evento), 'metodo' => 'PUT', 'cancelar' => route('eventos.index'), 'boton' => 'Guardar cambios'];
@endphp

@section('titulo', 'Editar '.$evento->nombre_evento)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.index') }}">Eventos</a> / <span aria-current="page">Editar</span>
    </nav>
    <h1 class="text-2xl font-bold">Editar evento</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('eventos._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Editar evento">
        @include('eventos._formulario', $formulario)
    </x-ui.dialogo>
@endsection
