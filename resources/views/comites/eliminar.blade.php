@extends(App\Support\Dialogo::layout())

@section('titulo', 'Eliminar '.$comite->nombre_comite)

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Eliminar «{{ $comite->nombre_comite }}»?</h1>
        @include('comites._eliminar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Eliminar «'.$comite->nombre_comite.'»?'" :leyenda="false">
        @include('comites._eliminar')
    </x-ui.dialogo>
@endsection
