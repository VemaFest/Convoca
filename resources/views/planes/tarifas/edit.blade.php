@extends(App\Support\Dialogo::layout())

@php
    $formulario = ['accion' => route('planes.tarifas.update', [$plan, $tarifa]), 'metodo' => 'PUT', 'cancelar' => route('planes.tarifas.index', $plan), 'boton' => 'Guardar cambios'];
@endphp

@section('titulo', 'Editar tarifa de '.$plan->nombre_plan)
@section('tema', 'anden')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('planes.index') }}">Planes</a> /
        <a href="{{ route('planes.show', $plan) }}">{{ $plan->nombre_plan }}</a> /
        <a href="{{ route('planes.tarifas.index', $plan) }}">Tarifas</a> /
        <span aria-current="page">Editar</span>
    </nav>
    <h1 class="text-2xl font-bold">Editar tarifa</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Plan «{{ $plan->nombre_plan }}».</p>

    @include('planes.tarifas._aviso_uso')
    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('planes.tarifas._formulario', $formulario)
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Editar tarifa" :subtitulo="'Plan «'.$plan->nombre_plan.'».'">
        @include('planes.tarifas._aviso_uso')
        @include('planes.tarifas._formulario', $formulario)
    </x-ui.dialogo>
@endsection
