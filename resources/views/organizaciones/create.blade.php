@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('organizaciones.store'), 'metodo' => 'POST', 'cancelar' => route('organizaciones.index'), 'boton' => 'Guardar organización'];
@endphp

@section('titulo', 'Nueva organización')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        Organizaciones / <span aria-current="page">Nueva organización</span>
    </nav>
    <h1 class="text-2xl font-bold">Nueva organización</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('organizaciones._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Nueva organización">
        @include('organizaciones._formulario', $formulario)
    </x-ui.dialogo>
@endsection
