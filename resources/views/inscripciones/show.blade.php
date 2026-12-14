@extends('layouts.app')

@section('titulo', 'Inscripción de '.$inscripcion->participante->nombreCompleto())

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.index') }}">Eventos</a> / <a href="{{ route('eventos.show', $inscripcion->evento) }}">{{ $inscripcion->evento->nombre_evento }}</a> / <a href="{{ route('eventos.inscripciones.index', $inscripcion->evento) }}">Inscripciones</a> / <span aria-current="page">Detalle</span>
    </nav>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">{{ $inscripcion->participante->nombreCompleto() }}</h1>
            <p class="mt-1"><x-ui.badge :tono="$inscripcion->estado->tono()">{{ $inscripcion->estado->nombre_estado_inscripcion }}</x-ui.badge></p>
        </div>
        @can('cambiarEstado', $inscripcion)
            <div class="flex flex-wrap items-center gap-3">
                @can('exonerar', $inscripcion)
                    @if ($inscripcion->evento->permiteCambiarInscripciones() && $inscripcion->estado_pago === 'Pendiente')
                        <a href="{{ route('inscripciones.exonerar.formulario', $inscripcion) }}" class="btn btn-secondary" data-dialogo>Exonerar</a>
                    @endif
                @endcan
                @can('delete', $inscripcion)
                    @if ($inscripcion->evento->permiteCambiarInscripciones() && ! $inscripcion->pagos()->exists())
                        <a href="{{ route('inscripciones.eliminar', $inscripcion) }}" class="btn btn-secondary" data-dialogo>Eliminar</a>
                    @endif
                @endcan
                @foreach ($acciones as $destino => $accion)
                    <form method="POST" action="{{ route('inscripciones.estado', $inscripcion) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="estado" value="{{ $destino }}">
                        <button type="submit" class="btn btn-secondary">{{ $accion }}</button>
                    </form>
                @endforeach
            </div>
        @endcan
    </div>

    @can('gafete', $inscripcion)
        @if (app(App\Services\GafetePdfService::class)->incluidosEnElPlan() && app(App\Services\GafetePdfService::class)->disponible($inscripcion))
            <div class="mb-4 flex flex-wrap items-center gap-3">
                <a href="{{ route('inscripciones.gafete-recepcion', $inscripcion) }}" class="btn btn-secondary">Gafete de recepción</a>
                <a href="{{ route('inscripciones.gafete', $inscripcion) }}" class="btn btn-secondary">Entrada con QR</a>
                @if (app(App\Services\EnviarGafeteService::class)->puedeEnviar($inscripcion))
                    <form method="POST" action="{{ route('inscripciones.enviar-gafete', $inscripcion) }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary">Enviar entrada por correo</button>
                    </form>
                @elseif (blank($inscripcion->participante->correo_electronico))
                    <span class="help">Sin correo registrado: no se le puede enviar la entrada.</span>
                @endif
            </div>
        @endif
    @endcan

    @can('regenerarQr', $inscripcion)
        @if (app(App\Services\GafetePdfService::class)->incluidosEnElPlan() && $inscripcion->id_estado_inscripcion !== App\Models\EstadoInscripcion::CANCELADA && $inscripcion->evento->id_estado_evento !== App\Models\EstadoEvento::CANCELADO)
            <p class="mb-4"><a href="{{ route('inscripciones.confirmar-qr', $inscripcion) }}" class="btn-link" data-dialogo>¿Se perdió el gafete? Regenerar el código</a></p>
        @endif
    @endcan

    @can('viewAny', App\Models\Pago::class)
        <p class="mb-4"><a href="{{ route('inscripciones.pagos.index', $inscripcion) }}" class="btn btn-primary">Pagos</a></p>
    @endcan

    <section class="card card-body w-full max-w-form" aria-labelledby="datos-inscripcion">
        <h2 id="datos-inscripcion" class="section-title">Datos de la inscripción</h2>

        <dl class="field-grid">
            <div>
                <dt class="label">Fecha</dt>
                <dd>{{ $inscripcion->fecha_inscripcion->format('d/m/Y') }}</dd>
            </div>
            <div>
                <dt class="label">Monto</dt>
                <dd>L {{ number_format((float) $inscripcion->monto, 2) }}</dd>
            </div>
            <div>
                <dt class="label">Pagado</dt>
                <dd>L {{ number_format((float) $inscripcion->total_pagado, 2) }}</dd>
            </div>
            <div>
                <dt class="label">Saldo</dt>
                <dd>L {{ number_format((float) $inscripcion->saldo, 2) }} <x-ui.badge :tono="config('convoca.tonos.estado_pago.'.$inscripcion->estado_pago, 'neutral')">{{ $inscripcion->estado_pago }}</x-ui.badge></dd>
            </div>
            <div class="field-wide">
                <dt class="label">Observaciones</dt>
                <dd class="{{ $inscripcion->observaciones === null ? 'cell-empty' : '' }}">{{ $inscripcion->observaciones ?? 'Sin observaciones' }}</dd>
            </div>
        </dl>
    </section>
@endsection
