@extends(App\Support\Dialogo::layout())

@section('titulo', 'Eliminar '.$actividad->titulo)

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Eliminar «{{ $actividad->titulo }}»?</h1>
        @include('actividades._eliminar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Eliminar «'.$actividad->titulo.'»?'" :leyenda="false">
        @include('actividades._eliminar')
    </x-ui.dialogo>
@endsection
