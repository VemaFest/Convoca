@extends('layouts.app')

@section('titulo', 'Registro de entrada · '.$evento->nombre_evento)

@section('contenido')
    {{-- Quien puede ver el evento conserva su menú; el resto, el encabezado corto de la puerta. --}}
    @can('view', $evento)
        @include('eventos._encabezado', ['evento' => $evento, 'pestana' => 'entrada'])
    @else
        <h1 class="mb-4 text-2xl font-bold">{{ $evento->nombre_evento }}</h1>
    @endcan

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <p class="cifra">{{ $totales['presentes'] }} de {{ $totales['confirmadas'] }} ingresaron</p>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('eventos.asistencia', $evento) }}" class="btn btn-secondary">Ver asistencia</a>
            <a href="{{ route('registro-entrada.index') }}" class="btn btn-secondary">Cambiar de evento</a>
        </div>
    </div>

    @if (! $evento->admiteRegistroDeEntrada())
        @if ($entrada)
            @include('registro-entrada._resultado')
        @endif
        <div class="alert alert-info">Las entradas se registran con el evento Abierto o Cerrado.</div>
    @else
        {{-- En el teléfono, una columna: el código arriba. En computadora, el código a la izquierda y la búsqueda al lado (diseño §4.11). --}}
        <div class="grid items-start gap-6 lg:grid-cols-5">
            <div class="min-w-0 lg:col-span-2">
                @if ($entrada)
                    @include('registro-entrada._resultado')
                @endif

                <div class="card card-body">
                    <div data-lector-qr hidden class="mb-4">
                        <button type="button" class="btn btn-secondary w-full" data-lector-boton>Escanear con la cámara</button>
                        <video data-lector-video playsinline muted hidden class="mt-3 w-full rounded-card"></video>
                        <p data-lector-estado aria-live="polite" class="help empty:hidden"></p>
                    </div>

                    <form method="POST" action="{{ route('registro-entrada.store', $evento) }}" data-lector-formulario>
                        @csrf
                        <label for="codigo_qr" class="label">Código del gafete</label>
                        <input id="codigo_qr" name="codigo_qr" class="input" maxlength="64" required autofocus autocomplete="off" autocapitalize="off" spellcheck="false" data-lector-codigo>
                        @error('codigo_qr')
                            <p class="help text-danger-fg">{{ $message }}</p>
                        @enderror
                        <button type="submit" class="btn btn-primary mt-3 w-full">Registrar entrada</button>
                    </form>
                </div>
            </div>

            <section class="min-w-0 lg:col-span-3" aria-labelledby="sin-gafete">
                <h2 id="sin-gafete" class="mb-3 text-base font-semibold">Sin gafete: buscar por nombre</h2>
                @include('asistencias._filtros', ['limpiar' => route('registro-entrada.show', $evento)])
                <div data-list-region id="lista-asistencia" class="card overflow-hidden">
                    @include('registro-entrada._asistentes', ['inscripciones' => $asistentes])
                </div>
            </section>
        </div>
    @endif
@endsection
