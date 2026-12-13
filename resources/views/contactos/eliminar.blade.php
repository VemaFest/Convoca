@extends(App\Support\Dialogo::layout())

@section('titulo', 'Eliminar '.$contacto->nombre_contacto)

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Eliminar «{{ $contacto->nombre_contacto }}»?</h1>
        @include('contactos._eliminar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Eliminar «'.$contacto->nombre_contacto.'»?'" :leyenda="false">
        @include('contactos._eliminar')
    </x-ui.dialogo>
@endsection
