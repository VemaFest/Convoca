@extends(App\Support\Dialogo::layout())

@section('titulo', 'Eliminar tarea')

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Eliminar la tarea «{{ $tarea->titulo }}»?</h1>
        @include('tareas._eliminar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Eliminar la tarea «'.$tarea->titulo.'»?'" :leyenda="false">
        @include('tareas._eliminar')
    </x-ui.dialogo>
@endsection
