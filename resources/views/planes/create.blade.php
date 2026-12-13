@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['plan' => $plan, 'accion' => route('planes.store'), 'metodo' => 'POST', 'cancelar' => route('planes.index'), 'boton' => 'Guardar plan'];
@endphp

@section('titulo', 'Nuevo plan')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        Planes / <span aria-current="page">Nuevo plan</span>
    </nav>
    <h1 class="text-2xl font-bold">Nuevo plan</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('planes._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Nuevo plan">
        @include('planes._formulario', $formulario)
    </x-ui.dialogo>
@endsection
