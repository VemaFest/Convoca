@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('sedes.store'), 'metodo' => 'POST', 'cancelar' => route('sedes.index'), 'boton' => 'Guardar sede'];
@endphp

@section('titulo', 'Nueva sede')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('sedes.index') }}">Sedes</a> / <span aria-current="page">Nueva sede</span>
    </nav>
    <h1 class="text-2xl font-bold">Nueva sede</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('sedes._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Nueva sede">
        @include('sedes._formulario', $formulario)
    </x-ui.dialogo>
@endsection
