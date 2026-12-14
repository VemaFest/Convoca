@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('planes.tarifas.store', $plan), 'metodo' => 'POST', 'cancelar' => route('planes.tarifas.index', $plan), 'boton' => 'Guardar tarifa'];
@endphp

@section('titulo', 'Nueva tarifa de '.$plan->nombre_plan)
@section('tema', 'anden')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('planes.index') }}">Planes</a> /
        <a href="{{ route('planes.show', $plan) }}">{{ $plan->nombre_plan }}</a> /
        <a href="{{ route('planes.tarifas.index', $plan) }}">Tarifas</a> /
        <span aria-current="page">Nueva</span>
    </nav>
    <h1 class="text-2xl font-bold">Nueva tarifa</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @if ($modalidades->isEmpty())
            @include('planes.tarifas._sin_modalidades')
        @else
            @include('planes.tarifas._formulario', $formulario)
        @endif
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Nueva tarifa">
        @if ($modalidades->isEmpty())
            @include('planes.tarifas._sin_modalidades')
        @else
            @include('planes.tarifas._formulario', $formulario)
        @endif
    </x-ui.dialogo>
@endsection
