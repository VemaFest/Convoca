@extends(App\Support\Dialogo::layout())

@php
    $textos = config('convoca.cambios_de_estado_evento.'.$estado);
    $titulo = '¿'.$textos['accion'].' «'.$evento->nombre_evento.'»?';
@endphp

@section('titulo', $textos['accion'])

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">{{ $titulo }}</h1>
        @include('eventos._estado')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="$titulo" :leyenda="false">
        @include('eventos._estado')
    </x-ui.dialogo>
@endsection
