@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('eventos.comites.store', $evento), 'metodo' => 'POST', 'cancelar' => route('eventos.comites.index', $evento), 'boton' => 'Guardar comité'];
@endphp

@section('titulo', 'Nuevo comité')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.index') }}">Eventos</a> / <a href="{{ route('eventos.comites.index', $evento) }}">Comités de {{ $evento->nombre_evento }}</a> / <span aria-current="page">Nuevo</span>
    </nav>
    <h1 class="text-2xl font-bold">Nuevo comité</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('comites._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Nuevo comité">
        @include('comites._formulario', $formulario)
    </x-ui.dialogo>
@endsection
