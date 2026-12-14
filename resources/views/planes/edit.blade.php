@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['plan' => $plan, 'accion' => route('planes.update', $plan), 'metodo' => 'PUT', 'cancelar' => route('planes.show', $plan), 'boton' => 'Guardar cambios'];
@endphp

@section('titulo', 'Editar '.$plan->nombre_plan)
@section('tema', 'anden')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('planes.index') }}">Planes</a> /
        <a href="{{ route('planes.show', $plan) }}">{{ $plan->nombre_plan }}</a> /
        <span aria-current="page">Editar</span>
    </nav>
    <h1 class="text-2xl font-bold">Editar plan</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    @include('planes._aviso_uso')
    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('planes._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Editar plan">
        @include('planes._aviso_uso')
        @include('planes._formulario', $formulario)
    </x-ui.dialogo>
@endsection
