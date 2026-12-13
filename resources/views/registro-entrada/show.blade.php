@extends('layouts.app')

@section('titulo', 'Registro de entrada · '.$evento->nombre_evento)

{{-- Pensada para el teléfono en la puerta: sin riel (diseño §4.11). --}}
@section('sin_riel', '1')

@section('contenido')
    <div class="w-full max-w-md">
        <div class="mb-4">
            <h1 class="text-xl font-bold">{{ $evento->nombre_evento }}</h1>
            <p class="text-meta text-ink-muted">{{ $totales['presentes'] }} de {{ $totales['confirmadas'] }} ingresaron</p>
            <a href="{{ route('registro-entrada.index') }}" class="btn-link">Cambiar de evento</a>
        </div>

        @if ($entrada)
            @include('registro-entrada._resultado')
        @endif

        @if (! $evento->admiteRegistroDeEntrada())
            <div class="alert alert-info">Las entradas se registran con el evento Abierto o Cerrado.</div>
        @else
        <div class="card card-body">
            <div data-lector-qr hidden class="mb-4">
                <button type="button" class="btn btn-secondary w-full" data-lector-boton>Escanear con la cámara</button>
                <video data-lector-video playsinline muted hidden class="mt-3 w-full rounded-card"></video>
                <p data-lector-estado aria-live="polite" class="help empty:hidden"></p>
            </div>

            <form method="POST" action="{{ route('registro-entrada.store', $evento) }}" data-lector-formulario>
                @csrf
                <label for="codigo_qr" class="label">Código del gafete</label>
                <input id="codigo_qr" name="codigo_qr" class="input" maxlength="64" required autocomplete="off" autocapitalize="off" spellcheck="false" data-lector-codigo>
                @error('codigo_qr')
                    <p class="help text-danger-fg">{{ $message }}</p>
                @enderror
                <button type="submit" class="btn btn-primary mt-3 w-full">Registrar entrada</button>
            </form>
        </div>

        <div class="mt-4 flex items-center justify-between gap-3">
            <h2 class="text-base font-semibold">Sin gafete: buscar por nombre</h2>
            <a href="{{ route('eventos.asistencia', $evento) }}" class="btn-link">Ver asistencia</a>
        </div>
        @include('asistencias._filtros', ['limpiar' => route('registro-entrada.show', $evento)])
        <div data-list-region id="lista-asistencia" class="card overflow-hidden">
            @include('registro-entrada._asistentes', ['inscripciones' => $asistentes])
        </div>
        @endif
    </div>
@endsection
