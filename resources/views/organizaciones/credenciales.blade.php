@extends(App\Support\Dialogo::layout())

{{-- RN-32: la respuesta del propio envío del alta. La contraseña está solo acá: esta pantalla no tiene ruta propia ni se puede volver a pedir. --}}
@section('titulo', 'Organización creada')

@section('contenido')
    <h1 class="mb-6 text-2xl font-bold">Organización creada</h1>

    <div class="card card-body w-full max-w-form">
        @include('organizaciones._credenciales')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo titulo="Organización creada" :leyenda="false">
        @include('organizaciones._credenciales')
    </x-ui.dialogo>
@endsection
