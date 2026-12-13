@extends(App\Support\Dialogo::layout())

@section('titulo', 'Eliminar '.$sede->nombre_sede)

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Eliminar «{{ $sede->nombre_sede }}»?</h1>
        @include('sedes._eliminar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Eliminar «'.$sede->nombre_sede.'»?'" :leyenda="false">
        @include('sedes._eliminar')
    </x-ui.dialogo>
@endsection
