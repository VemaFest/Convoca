@extends(App\Support\Dialogo::layout())

@section('titulo', 'Suspender '.$organizacion->nombre_organizacion)

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Suspender «{{ $organizacion->nombre_organizacion }}»?</h1>
        @include('organizaciones._suspender')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Suspender «'.$organizacion->nombre_organizacion.'»?'" :leyenda="false">
        @include('organizaciones._suspender')
    </x-ui.dialogo>
@endsection
