@extends(App\Support\Dialogo::layout())

@section('titulo', 'Duplicar '.$evento->nombre_evento)

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Duplicar «{{ $evento->nombre_evento }}»?</h1>
        @include('eventos._duplicar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Duplicar «'.$evento->nombre_evento.'»?'" :leyenda="false">
        @include('eventos._duplicar')
    </x-ui.dialogo>
@endsection
