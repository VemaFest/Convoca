@extends(App\Support\Dialogo::layout())

@section('titulo', 'Eliminar '.$plan->nombre_plan)

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Eliminar «{{ $plan->nombre_plan }}»?</h1>
        @include('planes._eliminar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Eliminar «'.$plan->nombre_plan.'»?'" :leyenda="false">
        @include('planes._eliminar')
    </x-ui.dialogo>
@endsection
