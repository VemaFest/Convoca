@extends('layouts.app')

@section('titulo', $evento->nombre_evento)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.index') }}">Eventos</a> / <span aria-current="page">Detalle</span>
    </nav>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-center gap-4">
            @if ($evento->logo_path)
                <x-ui.org-logo :path="$evento->logo_path" :nombre="$evento->nombre_evento" :size="64" />
            @endif
            <div>
                <h1 class="text-2xl font-bold">{{ $evento->nombre_evento }}</h1>
                <p class="mt-1"><x-ui.badge :tono="$evento->estado->tono()">{{ $evento->estado->nombre_estado_evento }}</x-ui.badge></p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            @can('ver-panel')
                <a href="{{ route('eventos.dashboard', $evento) }}" class="btn btn-secondary">Panel</a>
            @endcan
            @can('viewAny', App\Models\Inscripcion::class)
                <a href="{{ route('eventos.inscripciones.index', $evento) }}" class="btn btn-secondary">Inscripciones</a>
            @endcan
            @can('generarGafetes', App\Models\Inscripcion::class)
                @unless (! app(App\Services\GafetePdfService::class)->incluidosEnElPlan() || $evento->id_estado_evento === App\Models\EstadoEvento::CANCELADO || $evento->id_estado_evento === App\Models\EstadoEvento::BORRADOR)
                    <a href="{{ route('eventos.gafetes', $evento) }}" class="btn btn-secondary">Gafetes</a>
                @endunless
            @endcan
            @can('viewAny', App\Models\ActividadEvento::class)
                <a href="{{ route('eventos.actividades.index', $evento) }}" class="btn btn-secondary">Agenda</a>
            @endcan
            @can('viewAny', App\Models\ComiteEvento::class)
                <a href="{{ route('eventos.comites.index', $evento) }}" class="btn btn-secondary">Comités</a>
            @endcan
            @can('create', App\Models\Inscripcion::class)
                @if ($evento->admiteInscripciones())
                    <a href="{{ route('eventos.inscripciones.create', $evento) }}" class="btn btn-primary">Inscribir participante</a>
                @endif
            @endcan
            @can('cambiarEstado', $evento)
                @foreach ($siguientes as $estado)
                    <a href="{{ route('eventos.estado', ['evento' => $evento, 'estado' => $estado]) }}" class="btn btn-secondary" data-dialogo>{{ config('convoca.cambios_de_estado_evento.'.$estado.'.accion') }}</a>
                @endforeach
            @endcan
            @can('duplicar', $evento)
                <a href="{{ route('eventos.duplicar', $evento) }}" class="btn btn-secondary" data-dialogo>Duplicar</a>
            @endcan
            @can('update', $evento)
                @unless ($evento->esSoloLectura())
                    <a href="{{ route('eventos.edit', $evento) }}" class="btn btn-secondary" data-dialogo>Editar</a>
                @endunless
            @endcan
        </div>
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
@endsection
