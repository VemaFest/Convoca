@extends('layouts.app')

@section('titulo', 'Inscribir a '.$participante->nombreCompleto())

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre_evento }}</a> / <a href="{{ route('eventos.inscripciones.create', $evento) }}">Inscribir</a> / <span aria-current="page">Confirmar</span>
    </nav>
    <h1 class="text-2xl font-bold">Inscribir a {{ $participante->nombreCompleto() }}</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Se registra con el costo actual del evento: {{ $evento->costoParaMostrar() }}. Ese precio queda fijo aunque el costo cambie después.</p>

    @unless ($hayLugar)
        <p class="mb-4"><x-ui.badge tono="warning">Cupo lleno: quedará en Lista de espera</x-ui.badge></p>
    @endunless

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        <form method="POST" action="{{ route('eventos.inscripciones.store', $evento) }}" novalidate>
            @csrf
            <input type="hidden" name="id_participante" value="{{ $participante->getKey() }}">

            {{-- La fecha ya se sabe (hoy) y la observación es la excepción: van plegadas. --}}
            <details @if ($errors->hasAny(['fecha_inscripcion', 'observaciones']) || old('observaciones')) open @endif>
                <summary class="btn-link -ml-2">Cambiar la fecha o anotar algo</summary>
                <div class="field-grid mt-3">
                    <x-ui.field name="fecha_inscripcion" label="Fecha de inscripción">
                        <input id="fecha_inscripcion" name="fecha_inscripcion" type="date" class="input" value="{{ old('fecha_inscripcion', now()->toDateString()) }}"
                               @error('fecha_inscripcion') aria-invalid="true" aria-describedby="fecha_inscripcion-error" @enderror>
                    </x-ui.field>

                    <x-ui.field name="observaciones" label="Observaciones" class="field-wide">
                        <input id="observaciones" name="observaciones" type="text" class="input" maxlength="255" value="{{ old('observaciones') }}"
                               @error('observaciones') aria-invalid="true" aria-describedby="observaciones-error" @enderror>
                    </x-ui.field>
                </div>
            </details>

            <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-border pt-5">
                <a href="{{ route('eventos.inscripciones.create', $evento) }}" class="btn btn-ghost">Elegir a otra persona</a>
                <button type="submit" class="btn btn-primary">Inscribir</button>
            </div>
        </form>
    </div>
@endsection
