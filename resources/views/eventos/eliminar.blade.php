@extends(App\Support\Dialogo::layout())

@section('titulo', 'Eliminar '.$evento->nombre_evento)

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Eliminar «{{ $evento->nombre_evento }}»?</h1>
        @include('eventos._eliminar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Eliminar «'.$evento->nombre_evento.'»?'" :leyenda="false">
        @include('eventos._eliminar')
    </x-ui.dialogo>
@endsection
