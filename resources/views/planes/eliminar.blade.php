@extends(App\Support\Dialogo::layout())

@php($titulo = $organizaciones->isEmpty() ? '¿Eliminar «'.$plan->nombre_plan.'»?' : '«'.$plan->nombre_plan.'» no se puede eliminar todavía')

@section('titulo', 'Eliminar '.$plan->nombre_plan)
@section('tema', 'anden')

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="break-words text-2xl font-bold">{{ $titulo }}</h1>
        @include('planes._eliminar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="$titulo" :leyenda="false">
        @include('planes._eliminar')
    </x-ui.dialogo>
@endsection
