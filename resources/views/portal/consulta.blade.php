@extends('layouts.portal')

@section('titulo', 'Tu inscripción · '.$inscripcion->evento->nombre_evento)

@section('cabecera')
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
@endsection

@section('contenido')
    @php($enlace = route('portal.consulta', [$organizacion->slug, $inscripcion->codigo_qr]))

    <div>
        <h1 class="text-2xl font-bold">Tu inscripción a {{ $inscripcion->evento->nombre_evento }}</h1>
        <p class="mt-1"><x-ui.badge :tono="$inscripcion->estado->tono()">{{ $inscripcion->estado->nombre_estado_inscripcion }}</x-ui.badge></p>
    </div>

    @if ($eventoCancelado)
        <p class="alert alert-danger">Este evento fue cancelado. No hagás ningún pago.</p>
    @elseif ($inscripcion->id_estado_inscripcion === App\Models\EstadoInscripcion::PENDIENTE)
        <p class="alert alert-info">{{ $organizacion->nombre_organizacion }} tiene que confirmar tu inscripción. Cuando lo haga, volvé a este enlace: acá aparece tu código de entrada.</p>
    @endif

    {{-- Sin correo todavía, este enlace es lo único que une a la persona con su inscripción: va arriba de todo. --}}
    <section class="card card-body" aria-labelledby="tu-enlace">
        <h2 id="tu-enlace" class="section-title">Guardá tu enlace</h2>
        <p>Es la única forma de volver a esta página. Copialo y guardalo, o marcá esta página como favorita. No lo compartás: quien lo tenga puede ver tu inscripción.</p>

        <label for="enlace" class="label mt-4">Tu enlace de consulta</label>
        <textarea id="enlace" class="textarea break-all" rows="5" readonly>{{ $enlace }}</textarea>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            {{-- Sin JS no aparece: el texto se puede seleccionar y copiar a mano. --}}
            <button type="button" class="btn btn-primary" data-copiar="enlace" hidden>Copiar enlace</button>
            <p class="text-meta text-ink-muted" data-copiar-aviso="enlace" aria-live="polite"></p>
        </div>
    </section>

    @if ($qr !== null)
        <section class="card card-body" aria-labelledby="tu-codigo">
            <h2 id="tu-codigo" class="section-title">Tu código de entrada</h2>
            <p>Mostralo en la puerta, desde el teléfono o impreso.</p>
            <img class="mx-auto mt-3 w-full max-w-64" src="{{ $qr }}" width="480" height="480" alt="Código QR de tu inscripción">
            <p class="mt-3"><a href="{{ route('portal.gafete', [$organizacion->slug, $inscripcion->codigo_qr]) }}" class="btn btn-primary">Descargar mi gafete</a></p>
        </section>
    @endif

    @if ($enEspera && ! $eventoCancelado)
        <p class="alert alert-info">Estás en la lista de espera: todavía no tenés un lugar y no tenés que pagar nada. La organización te avisa si se libera uno.</p>
    @elseif ($porPagar)
        <section class="card card-body" aria-labelledby="como-pagar">
            <h2 id="como-pagar" class="section-title">Cómo pagar</h2>
            <p>Coordiná el pago de <strong>L {{ number_format((float) $inscripcion->saldo, 2) }}</strong> con {{ $organizacion->nombre_organizacion }}. Decí tu nombre y el evento.</p>
            <ul class="mt-2">
                <li>Correo: <a href="mailto:{{ $organizacion->correo_contacto }}" class="btn-link">{{ $organizacion->correo_contacto }}</a></li>
                @if ($organizacion->telefono !== null)
                    <li>Teléfono: <a href="tel:{{ $organizacion->telefono }}" class="btn-link">{{ $organizacion->telefono }}</a></li>
                @endif
            </ul>

            {{-- Simulación, sin pasarela: no hay formulario ni `name`, los datos son de muestra y no se pueden escribir,
                 así nadie entrega una tarjeta de verdad. No registra ningún pago. --}}
            <div class="mt-6 border-t border-border pt-4" data-pago-demo hidden>
                <h3 class="text-base font-semibold">Pago en línea (demostración)</h3>
                <p class="alert alert-warning mt-2">Es una muestra: no se cobra nada y tu saldo no cambia.</p>
                <div class="field-grid mt-4">
                    <div class="field-wide">
                        <label for="demo-tarjeta" class="label">Número de tarjeta de muestra</label>
                        <input id="demo-tarjeta" class="input" value="4242 4242 4242 4242" readonly autocomplete="off">
                    </div>
                    <div>
                        <label for="demo-vence" class="label">Vence</label>
                        <input id="demo-vence" class="input" value="12/30" readonly autocomplete="off">
                    </div>
                    <div>
                        <label for="demo-cvv" class="label">Código</label>
                        <input id="demo-cvv" class="input" value="123" readonly autocomplete="off">
                    </div>
                </div>
                <button type="button" class="btn btn-primary mt-4">Simular pago de L {{ number_format((float) $inscripcion->saldo, 2) }}</button>
                <p class="mt-3" aria-live="polite" data-pago-aviso="Pago simulado. No se cobró nada: coordiná el pago con {{ $organizacion->nombre_organizacion }}."></p>
            </div>
        </section>
    @endif

    <section class="card card-body" aria-labelledby="datos-inscripcion">
        <h2 id="datos-inscripcion" class="section-title">Detalle</h2>
        <dl class="field-grid">
            <div>
                <dt class="label">Fecha del evento</dt>
                <dd>{{ $inscripcion->evento->fecha_inicio->format('d/m/Y H:i') }}</dd>
            </div>
            <div>
                <dt class="label">Lugar</dt>
                <dd class="{{ $inscripcion->evento->sede === null ? 'cell-empty' : '' }}">{{ $inscripcion->evento->sede?->nombre_sede ?? 'Por definir' }}</dd>
            </div>
            <div>
                <dt class="label">Monto</dt>
                <dd>{{ (float) $inscripcion->monto === 0.0 ? 'Sin costo' : 'L '.number_format((float) $inscripcion->monto, 2) }}</dd>
            </div>
            @if ((float) $inscripcion->monto > 0)
                <div>
                    <dt class="label">Pagado</dt>
                    <dd>L {{ number_format((float) $inscripcion->total_pagado, 2) }}</dd>
                </div>
                <div>
                    <dt class="label">Saldo</dt>
                    <dd>L {{ number_format((float) $inscripcion->saldo, 2) }}</dd>
                </div>
                <div>
                    <dt class="label">Estado del pago</dt>
                    <dd><x-ui.badge :tono="config('convoca.tonos.estado_pago.'.$inscripcion->estado_pago, 'neutral')">{{ $inscripcion->estado_pago }}</x-ui.badge></dd>
                </div>
            @endif
            <div class="field-wide">
                <dt class="label">Código de inscripción</dt>
                <dd class="break-all text-meta text-ink-muted">{{ $inscripcion->codigo_qr }}</dd>
            </div>
        </dl>
    </section>
@endsection
