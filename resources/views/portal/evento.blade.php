@extends('layouts.portal')

@section('titulo', $evento->nombre_evento)

@section('contenido')
    <div>
        <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
            <a href="{{ route('portal.cartelera', $organizacion->slug) }}">Eventos</a> / <span aria-current="page">Detalle</span>
        </nav>
        <div class="flex items-center gap-4">
            @if ($evento->logo_path)
                <x-ui.org-logo :path="$evento->logo_path" :nombre="$evento->nombre_evento" :size="64" />
            @endif
            <h1 class="text-2xl font-bold">{{ $evento->nombre_evento }}</h1>
        </div>
    </div>

    <p><a href="{{ route('portal.inscripcion.create', [$organizacion->slug, $evento->id_evento]) }}" class="btn btn-primary">{{ $cuposDisponibles === 0 ? 'Anotarme en la lista de espera' : 'Inscribirme' }}</a></p>

    <section class="card card-body" aria-labelledby="datos-evento">
        <h2 id="datos-evento" class="section-title">Datos del evento</h2>

        <dl class="field-grid">
            @if ($evento->descripcion !== null)
                <div class="field-wide">
                    <dt class="label">Descripción</dt>
                    <dd class="whitespace-pre-line">{{ $evento->descripcion }}</dd>
                </div>
            @endif
            <div>
                <dt class="label">Tipo de evento</dt>
                <dd>{{ $evento->tipoEvento->nombre_tipo_evento }}</dd>
            </div>
            <div>
                <dt class="label">Costo</dt>
                <dd>{{ $evento->costoParaMostrar() }}</dd>
            </div>
            <div>
                <dt class="label">Inicio</dt>
                <dd>{{ $evento->fecha_inicio->format('d/m/Y H:i') }}</dd>
            </div>
            <div>
                <dt class="label">Fin</dt>
                <dd>{{ $evento->fecha_fin->format('d/m/Y H:i') }}</dd>
            </div>
            <div class="field-wide">
                <dt class="label">Cupos</dt>
                @if ($cuposDisponibles === null)
                    <dd>Sin límite de cupo</dd>
                @elseif ($cuposDisponibles > 0)
                    <dd>Quedan {{ $cuposDisponibles }} {{ $cuposDisponibles === 1 ? 'lugar' : 'lugares' }}</dd>
                @else
                    <dd>Cupo lleno. Todavía podés anotarte en la lista de espera.</dd>
                @endif
            </div>
        </dl>
    </section>

    <section class="card card-body" aria-labelledby="lugar-evento">
        <h2 id="lugar-evento" class="section-title">Lugar</h2>
        @if ($evento->sede === null)
            <p class="cell-empty">Por definir</p>
        @else
            <p class="font-semibold">{{ $evento->sede->nombre_sede }}</p>
            @if ($evento->sede->direccion !== null)
                <p class="text-ink-muted">{{ $evento->sede->direccion }}</p>
            @endif
            <x-ui.mapa :sede="$evento->sede" class="mt-4" />
        @endif
    </section>

    @if ($actividades->isNotEmpty())
        <section class="card card-body" aria-labelledby="agenda-evento">
            <h2 id="agenda-evento" class="section-title">Agenda</h2>
            <ol class="divide-y divide-border">
                @foreach ($actividades as $actividad)
                    <li class="py-3">
                        <p class="text-meta text-ink-muted">{{ $actividad->fecha_hora_inicio->format('d/m/Y H:i') }} a {{ $actividad->fecha_hora_fin->format('H:i') }}</p>
                        <p class="font-semibold">{{ $actividad->titulo }}</p>
                        @php($detalle = array_filter([$actividad->expositor, $actividad->lugar]))
                        @if ($detalle !== [])
                            <p class="text-meta text-ink-muted">{{ implode(' · ', $detalle) }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endif
@endsection
