@extends(App\Support\Dialogo::layout())

@section('titulo', 'Rol de '.$miembro->participante->nombreCompleto())

@section('contenido')
    <h1 class="mb-6 text-2xl font-bold">Rol de {{ $miembro->participante->nombreCompleto() }}</h1>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('miembros._formulario')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'Rol de '.$miembro->participante->nombreCompleto()">
        @include('miembros._formulario')
    </x-ui.dialogo>
@endsection
