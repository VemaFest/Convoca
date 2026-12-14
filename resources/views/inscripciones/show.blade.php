@extends('layouts.app')

@section('titulo', 'Inscripción de '.$inscripcion->participante->nombreCompleto())

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.index') }}">Eventos</a> / <a href="{{ route('eventos.show', $inscripcion->evento) }}">{{ $inscripcion->evento->nombre_evento }}</a> / <a href="{{ route('eventos.inscripciones.index', $inscripcion->evento) }}">Inscripciones</a> / <span aria-current="page">Detalle</span>
    </nav>
    <div class="mb-4 flex flex-wrap items-center gap-4">
        <h1 class="min-w-0 break-words text-2xl font-bold">{{ $inscripcion->participante->nombreCompleto() }}</h1>
        <x-ui.badge :tono="$inscripcion->estado->tono()">{{ $inscripcion->estado->nombre_estado_inscripcion }}</x-ui.badge>
    </div>

    @php
        // El paso que sigue es el único botón primario: confirmar (o promover) y, si no, cobrar.
        $confirmar = App\Models\EstadoInscripcion::CONFIRMADA;
        $cancelar = App\Models\EstadoInscripcion::CANCELADA;
        $puedeConfirmar = isset($acciones[$confirmar]) && auth()->user()->can('cambiarEstado', $inscripcion);
    @endphp
    <div class="mb-6 flex flex-wrap items-center gap-3">
        @can('cambiarEstado', $inscripcion)
            @foreach (collect($acciones)->except($cancelar) as $destino => $accion)
                <form method="POST" action="{{ route('inscripciones.estado', $inscripcion) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="estado" value="{{ $destino }}">
                    <button type="submit" class="btn {{ $destino === $confirmar ? 'btn-primary' : 'btn-secondary' }}">{{ $accion }}</button>
                </form>
            @endforeach
        @endcan
        @can('viewAny', App\Models\Pago::class)
            @can('create', App\Models\Pago::class)
                @if ($cobrable && (float) $inscripcion->saldo > 0)
                    <a href="{{ route('inscripciones.pagos.create', $inscripcion) }}" class="btn {{ $puedeConfirmar ? 'btn-secondary' : 'btn-primary' }}">Registrar pago</a>
                @endif
            @endcan
            <a href="{{ route('inscripciones.pagos.index', $inscripcion) }}" class="btn btn-secondary">Pagos</a>
        @endcan
        @can('exonerar', $inscripcion)
            @if ($inscripcion->evento->permiteCambiarInscripciones() && $inscripcion->estado_pago === 'Pendiente')
                <a href="{{ route('inscripciones.exonerar.formulario', $inscripcion) }}" class="btn btn-secondary" data-dialogo>Exonerar</a>
            @endif
        @endcan
    </div>

    <div class="grid items-start gap-4 xl:grid-cols-2">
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

    @php
        $pdf = app(App\Services\GafetePdfService::class);
        $conGafete = auth()->user()->can('gafete', $inscripcion) && $pdf->incluidosEnElPlan() && $pdf->disponible($inscripcion);
        $conRegenerar = auth()->user()->can('regenerarQr', $inscripcion) && $pdf->incluidosEnElPlan()
            && $inscripcion->id_estado_inscripcion !== App\Models\EstadoInscripcion::CANCELADA && $inscripcion->evento->id_estado_evento !== App\Models\EstadoEvento::CANCELADO;
    @endphp
    @if ($conGafete || $conRegenerar)
        <section class="card card-body w-full max-w-form" aria-labelledby="gafete">
            <h2 id="gafete" class="section-title">Entrada y gafete</h2>
            @if ($conGafete)
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('inscripciones.gafete', $inscripcion) }}" class="btn btn-secondary">Entrada con QR</a>
                    <a href="{{ route('inscripciones.gafete-recepcion', $inscripcion) }}" class="btn btn-secondary">Gafete de recepción</a>
                    @if (app(App\Services\EnviarGafeteService::class)->puedeEnviar($inscripcion))
                        <form method="POST" action="{{ route('inscripciones.enviar-gafete', $inscripcion) }}">
                            @csrf
                            <button type="submit" class="btn btn-secondary">Enviar entrada por correo</button>
                        </form>
                    @endif
                </div>
                @if (blank($inscripcion->participante->correo_electronico))
                    <p class="help">Sin correo registrado: no se le puede enviar la entrada.</p>
                @endif
            @endif
            @if ($conRegenerar)
                <p class="mt-3"><a href="{{ route('inscripciones.confirmar-qr', $inscripcion) }}" class="btn-link -ml-2" data-dialogo>¿Se perdió el gafete? Regenerar el código</a></p>
            @endif
        </section>
    @endif
    </div>

    @php
        $puedeCancelar = isset($acciones[$cancelar]) && auth()->user()->can('cambiarEstado', $inscripcion);
        $puedeEliminar = auth()->user()->can('delete', $inscripcion) && $inscripcion->evento->permiteCambiarInscripciones() && ! $inscripcion->pagos()->exists();
    @endphp
    @if ($puedeCancelar || $puedeEliminar)
        <div class="zona-peligro mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-border pt-4">
            <p class="text-ink-muted">{{ $puedeEliminar ? 'Si desistió, cancelala: queda en el listado. Eliminar es para una cargada por error.' : 'Si desistió, cancelala: queda en el listado.' }}</p>
            <div class="flex flex-wrap items-center gap-3">
                @if ($puedeCancelar)
                    <form method="POST" action="{{ route('inscripciones.estado', $inscripcion) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="estado" value="{{ $cancelar }}">
                        <button type="submit" class="btn btn-secondary">{{ $acciones[$cancelar] }}</button>
                    </form>
                @endif
                @if ($puedeEliminar)
                    <a href="{{ route('inscripciones.eliminar', $inscripcion) }}" class="btn btn-secondary" data-dialogo>Eliminar</a>
                @endif
            </div>
        </div>
    @endif
@endsection
