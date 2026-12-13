@extends(App\Support\Dialogo::layout())

@section('titulo', 'Eliminar '.$participante->nombreCompleto())

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Eliminar a «{{ $participante->nombreCompleto() }}»?</h1>
        @include('participantes._eliminar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Eliminar a «'.$participante->nombreCompleto().'»?'" :leyenda="false">
        @include('participantes._eliminar')
    </x-ui.dialogo>
@endsection
