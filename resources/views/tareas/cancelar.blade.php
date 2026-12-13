@extends(App\Support\Dialogo::layout())

@section('titulo', 'Cancelar tarea')

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Cancelar la tarea «{{ $tarea->titulo }}»?</h1>
        @include('tareas._cancelar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Cancelar la tarea «'.$tarea->titulo.'»?'" :leyenda="false">
        @include('tareas._cancelar')
    </x-ui.dialogo>
@endsection
