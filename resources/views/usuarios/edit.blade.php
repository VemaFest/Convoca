@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('usuarios.update', $usuario), 'metodo' => 'PUT', 'cancelar' => route('usuarios.index'), 'boton' => 'Guardar cambios'];
@endphp

@section('titulo', 'Editar '.$usuario->name)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        Usuarios / <span aria-current="page">Editar</span>
    </nav>
    <h1 class="text-2xl font-bold">Editar usuario</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('usuarios._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Editar usuario">
        @include('usuarios._formulario', $formulario)
    </x-ui.dialogo>
@endsection
