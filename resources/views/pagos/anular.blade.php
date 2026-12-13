@extends(App\Support\Dialogo::layout())

@section('titulo', 'Anular pago')

@section('contenido')
    <div class="card card-body w-full max-w-md">
        <h1 class="text-xl font-bold">¿Anular el pago de L {{ number_format((float) $pago->monto, 2) }}?</h1>
        @include('pagos._anular')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'¿Anular el pago de L '.number_format((float) $pago->monto, 2).'?'" :leyenda="false">
        @include('pagos._anular')
    </x-ui.dialogo>
@endsection
