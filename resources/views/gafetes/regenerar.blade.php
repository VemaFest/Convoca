@extends(App\Support\Dialogo::layout())

@section('titulo', 'Regenerar el código de '.$inscripcion->participante->nombreCompleto())

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Regenerar el código de {{ $inscripcion->participante->nombreCompleto() }}?</h1>
        @include('gafetes._regenerar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Regenerar el código de '.$inscripcion->participante->nombreCompleto().'?'" :leyenda="false">
        @include('gafetes._regenerar')
    </x-ui.dialogo>
@endsection
