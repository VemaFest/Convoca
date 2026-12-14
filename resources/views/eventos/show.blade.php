@extends('layouts.app')

@section('titulo', $evento->nombre_evento)

@section('contenido')
    @include('eventos._encabezado', ['evento' => $evento, 'pestana' => 'datos'])

    @php
        $puedeCambiar = auth()->user()->can('cambiarEstado', $evento);
        $porAbrir = $puedeCambiar && $evento->id_estado_evento === App\Models\EstadoEvento::BORRADOR && in_array(App\Models\EstadoEvento::ABIERTO, $siguientes, true);
    @endphp

    {{-- Qué sigue: en Borrador, abrirlo; abierto, el enlace que se comparte. --}}
    @if ($porAbrir)
        <div class="salida mb-6 justify-between">
            <p><span class="titulo-salida block">Todavía no recibe inscripciones</span>Está en Borrador: no aparece en el portal público.</p>
            <a href="{{ route('eventos.estado', ['evento' => $evento, 'estado' => App\Models\EstadoEvento::ABIERTO]) }}" class="btn btn-primary" data-dialogo>Abrir</a>
        </div>
    @elseif ($evento->admiteInscripciones())
        <div class="salida mb-6 justify-between">
            <p><span class="titulo-salida block">Inscripciones abiertas</span>{{ $confirmados }} {{ $evento->cupo === null ? 'confirmados, sin límite de cupo' : 'de '.$evento->cupo.' confirmados' }}</p>
            <div class="min-w-0 flex-1 basis-72">
                <label for="enlace-publico" class="label">Enlace para inscribirse</label>
                <div class="flex flex-wrap gap-2">
                    <input id="enlace-publico" class="input min-w-0 flex-1" readonly value="{{ route('portal.inscripcion.create', [$evento->organizacion->slug, $evento]) }}">
                    <button type="button" class="btn btn-secondary" data-copiar="enlace-publico" hidden>Copiar enlace</button>
                </div>
                <p class="text-meta" data-copiar-aviso="enlace-publico" aria-live="polite"></p>
            </div>
        </div>
    @endif

    <div class="mb-6 flex flex-wrap items-center gap-3">
            @can('create', App\Models\Inscripcion::class)
                @if ($evento->admiteInscripciones())
                    <a href="{{ route('eventos.inscripciones.create', $evento) }}" class="btn btn-primary">Inscribir participante</a>
                @endif
            @endcan
            @if ($puedeCambiar)
                @foreach ($siguientes as $estado)
                    @unless ($estado === App\Models\EstadoEvento::CANCELADO || ($porAbrir && $estado === App\Models\EstadoEvento::ABIERTO))
                        <a href="{{ route('eventos.estado', ['evento' => $evento, 'estado' => $estado]) }}" class="btn btn-secondary" data-dialogo>{{ config('convoca.cambios_de_estado_evento.'.$estado.'.accion') }}</a>
                    @endunless
                @endforeach
            @endif
            @can('update', $evento)
                @unless ($evento->esSoloLectura())
                    <a href="{{ route('eventos.edit', $evento) }}" class="btn btn-secondary" data-dialogo>Editar</a>
                @endunless
            @endcan
            @can('duplicar', $evento)
                <a href="{{ route('eventos.duplicar', $evento) }}" class="btn btn-secondary" data-dialogo>Duplicar</a>
            @endcan
            @can('generarGafetes', App\Models\Inscripcion::class)
                @unless (! app(App\Services\GafetePdfService::class)->incluidosEnElPlan() || $evento->id_estado_evento === App\Models\EstadoEvento::CANCELADO || $evento->id_estado_evento === App\Models\EstadoEvento::BORRADOR)
                    <a href="{{ route('eventos.gafetes', $evento) }}" class="btn btn-secondary">Gafetes</a>
                @endunless
            @endcan
    </div>

    <section class="card card-body w-full max-w-form" aria-labelledby="datos-evento">
        <h2 id="datos-evento" class="section-title">Datos del evento</h2>

        <dl class="field-grid">
            <div class="field-wide">
                <dt class="label">Descripción</dt>
                <dd class="whitespace-pre-line {{ $evento->descripcion === null ? 'cell-empty' : '' }}">{{ $evento->descripcion ?? 'Sin descripción' }}</dd>
            </div>
            <div>
                <dt class="label">Tipo de evento</dt>
                <dd>{{ $evento->tipoEvento->nombre_tipo_evento }}{{ $evento->tipoEvento->trashed() ? ' (eliminado)' : '' }}</dd>
            </div>
            <div>
                <dt class="label">Sede</dt>
                @if ($evento->sede === null)
                    <dd class="cell-empty">Sin definir todavía</dd>
                @elseif ($evento->sede->trashed())
                    {{-- Sin enlace: el detalle de una sede de la papelera no existe. --}}
                    <dd>{{ $evento->sede->nombre_sede }} (eliminada)</dd>
                @else
                    <dd><a href="{{ route('sedes.show', $evento->sede) }}" class="btn-link">{{ $evento->sede->nombre_sede }}</a></dd>
                @endif
            </div>
            <div>
                <dt class="label">Inicio</dt>
                <dd>{{ $evento->fecha_inicio->format('d/m/Y H:i') }}</dd>
            </div>
            <div>
                <dt class="label">Fin</dt>
                <dd>{{ $evento->fecha_fin->format('d/m/Y H:i') }}</dd>
            </div>
            <div>
                <dt class="label">Cupo</dt>
                <dd class="{{ $evento->cupo === null ? 'cell-empty' : '' }}">{{ $evento->cupo ?? 'Sin límite' }}</dd>
            </div>
            <div>
                <dt class="label">Costo</dt>
                <dd>{{ $evento->costoParaMostrar() }}</dd>
            </div>
        </dl>
    </section>

    @php($cancelable = $puedeCambiar && in_array(App\Models\EstadoEvento::CANCELADO, $siguientes, true))
    @if ($cancelable || auth()->user()->can('delete', $evento))
        <div class="zona-peligro mt-8 flex flex-col gap-3 border-t border-border pt-4">
            @if ($cancelable)
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-ink-muted">Cancelarlo lo deja de solo lectura. No se puede deshacer.</p>
                    <a href="{{ route('eventos.estado', ['evento' => $evento, 'estado' => App\Models\EstadoEvento::CANCELADO]) }}" class="btn btn-secondary" data-dialogo>Cancelar evento</a>
                </div>
            @endif
            @can('delete', $evento)
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-ink-muted">Eliminarlo lo manda a la papelera.</p>
                    <a href="{{ route('eventos.eliminar', $evento) }}" class="btn btn-secondary" data-dialogo>Eliminar evento</a>
                </div>
            @endcan
        </div>
    @endif
@endsection
