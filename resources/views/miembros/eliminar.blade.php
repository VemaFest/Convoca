@extends(App\Support\Dialogo::layout())

@section('titulo', 'Quitar a '.$miembro->participante->nombreCompleto())

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Quitar a {{ $miembro->participante->nombreCompleto() }} del comité?</h1>
        @include('miembros._eliminar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Quitar a '.$miembro->participante->nombreCompleto().' del comité?'" :leyenda="false">
        @include('miembros._eliminar')
    </x-ui.dialogo>
@endsection
