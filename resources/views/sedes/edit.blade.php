@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('sedes.update', $sede), 'metodo' => 'PUT', 'cancelar' => route('sedes.index'), 'boton' => 'Guardar cambios'];
@endphp

@section('titulo', 'Editar '.$sede->nombre_sede)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('sedes.index') }}">Sedes</a> / <span aria-current="page">Editar</span>
    </nav>
    <h1 class="text-2xl font-bold">Editar sede</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('sedes._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Editar sede">
        @include('sedes._formulario', $formulario)
    </x-ui.dialogo>
@endsection
