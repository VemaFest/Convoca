@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('organizaciones.update', $organizacion), 'metodo' => 'PUT', 'cancelar' => route('organizaciones.index'), 'boton' => 'Guardar cambios'];
@endphp

@section('titulo', 'Editar '.$organizacion->nombre_organizacion)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('organizaciones.index') }}">Organizaciones</a> /
        <span aria-current="page">{{ $organizacion->nombre_organizacion }}</span>
    </nav>
    <h1 class="text-2xl font-bold">Editar organización</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('organizaciones._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Editar organización">
        @include('organizaciones._formulario', $formulario)
    </x-ui.dialogo>
@endsection
