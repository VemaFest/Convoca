@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['plan' => $plan, 'accion' => route('planes.store'), 'metodo' => 'POST', 'cancelar' => route('planes.index'), 'boton' => 'Guardar plan'];
@endphp

@section('titulo', 'Nuevo plan')
@section('tema', 'anden')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('planes.index') }}">Planes</a> / <span aria-current="page">Nuevo plan</span>
    </nav>
    <h1 class="text-2xl font-bold">Nuevo plan</h1>
    <p class="mb-6 mt-1 text-ink-muted">Al guardarlo vas a sus tarifas: sin precio no se puede asignar a ninguna organización. Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('planes._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Nuevo plan" subtitulo="Al guardarlo vas a sus tarifas. El nombre es obligatorio.">
        @include('planes._formulario', $formulario)
    </x-ui.dialogo>
@endsection
