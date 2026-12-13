@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('comites.update', $comite), 'metodo' => 'PUT', 'cancelar' => route('eventos.comites.index', $evento), 'boton' => 'Guardar cambios'];
@endphp

@section('titulo', 'Editar '.$comite->nombre_comite)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre_evento }}</a> / <a href="{{ route('eventos.comites.index', $evento) }}">Comités</a> / <span aria-current="page">Editar</span>
    </nav>
    <h1 class="text-2xl font-bold">Editar comité</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('comites._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Editar comité">
        @include('comites._formulario', $formulario)
    </x-ui.dialogo>
@endsection
