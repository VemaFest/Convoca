@extends(App\Support\Dialogo::layout())

@section('titulo', 'Eliminar tarifa de '.$plan->nombre_plan)
@section('tema', 'anden')

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Eliminar la tarifa «{{ $tarifa->modalidad->nombre_modalidad }}»?</h1>
        @include('planes.tarifas._eliminar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Eliminar la tarifa «'.$tarifa->modalidad->nombre_modalidad.'»?'" :leyenda="false">
        @include('planes.tarifas._eliminar')
    </x-ui.dialogo>
@endsection
