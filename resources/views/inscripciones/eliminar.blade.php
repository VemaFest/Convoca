@extends(App\Support\Dialogo::layout())

@section('titulo', 'Eliminar la inscripción de '.$inscripcion->participante->nombreCompleto())

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Eliminar la inscripción de {{ $inscripcion->participante->nombreCompleto() }}?</h1>
        @include('inscripciones._eliminar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Eliminar la inscripción de '.$inscripcion->participante->nombreCompleto().'?'" :leyenda="false">
        @include('inscripciones._eliminar')
    </x-ui.dialogo>
@endsection
