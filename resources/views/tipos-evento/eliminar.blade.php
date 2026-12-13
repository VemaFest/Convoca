@extends(App\Support\Dialogo::layout())

@section('titulo', 'Eliminar '.$tipo->nombre_tipo_evento)

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Eliminar «{{ $tipo->nombre_tipo_evento }}»?</h1>
        @include('tipos-evento._eliminar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Eliminar «'.$tipo->nombre_tipo_evento.'»?'" :leyenda="false">
        @include('tipos-evento._eliminar')
    </x-ui.dialogo>
@endsection
