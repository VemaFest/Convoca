@extends(App\Support\Dialogo::layout())

@section('titulo', 'Anular entrada')

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Anular esta entrada?</h1>
        @include('asistencias._eliminar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="¿Anular esta entrada?" :leyenda="false">
        @include('asistencias._eliminar')
    </x-ui.dialogo>
@endsection
