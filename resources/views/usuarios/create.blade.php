@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('usuarios.store'), 'metodo' => 'POST', 'cancelar' => route('usuarios.index'), 'boton' => 'Guardar usuario'];
@endphp

@section('titulo', 'Nuevo usuario')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        Usuarios / <span aria-current="page">Nuevo usuario</span>
    </nav>
    <h1 class="text-2xl font-bold">Nuevo usuario</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('usuarios._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Nuevo usuario">
        @include('usuarios._formulario', $formulario)
    </x-ui.dialogo>
@endsection
