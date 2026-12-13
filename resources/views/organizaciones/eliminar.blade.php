@extends(App\Support\Dialogo::layout())

@section('titulo', 'Eliminar '.$organizacion->nombre_organizacion)

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Eliminar «{{ $organizacion->nombre_organizacion }}»?</h1>
        @include('organizaciones._eliminar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Eliminar «'.$organizacion->nombre_organizacion.'»?'" :leyenda="false">
        @include('organizaciones._eliminar')
    </x-ui.dialogo>
@endsection
