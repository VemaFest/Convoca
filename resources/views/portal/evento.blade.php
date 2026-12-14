@extends('layouts.portal')

@section('titulo', $evento->nombre_evento)

@section('ancho', 'max-w-5xl')

@section('contenido')
    <div>
        <nav aria-label="Migas" class="mb-3 text-meta text-ink-muted">
            <a href="{{ route('portal.cartelera', $organizacion->slug) }}">Eventos</a> / <span aria-current="page">Detalle</span>
        </nav>
        <div class="flex items-center gap-4">
            @if ($evento->logo_path)
                <x-ui.org-logo :path="$evento->logo_path" :nombre="$evento->nombre_evento" :size="64" />
            @endif
            <div class="min-w-0">
                <h1 class="text-3xl font-bold">{{ $evento->nombre_evento }}</h1>
                <p class="text-base text-ink-muted">{{ $evento->tipoEvento->nombre_tipo_evento }}</p>
            </div>
        </div>
    </div>

    <div class="portal-detalle">
        {{-- Lo que decide si alguien se inscribe, junto al botón. Va primero: en teléfono se lee antes que la descripción. --}}
        <section class="salida" aria-label="Fecha, costo y cupo">
            <div class="w-full">
                <p class="titulo-salida">{{ $evento->fecha_inicio->format('d/m/Y H:i') }} a {{ $evento->fecha_fin->format($evento->fecha_inicio->isSameDay($evento->fecha_fin) ? 'H:i' : 'd/m/Y H:i') }}</p>
                <p class="mt-2">{{ $evento->sede?->nombre_sede ?? 'Lugar por definir' }}</p>
                <p class="hora mt-3">{{ $evento->costoParaMostrar() }}</p>
                <p class="mt-1 font-semibold">
                    @if ($cuposDisponibles === null)
                        Sin límite de cupo
                    @elseif ($cuposDisponibles > 0)
                        Quedan {{ $cuposDisponibles }} {{ $cuposDisponibles === 1 ? 'lugar' : 'lugares' }}
                    @else
                        Cupo lleno. Todavía podés anotarte en la lista de espera.
                    @endif
                </p>
            </div>
            <a href="{{ route('portal.inscripcion.create', [$organizacion->slug, $evento->id_evento]) }}" class="btn btn-cta w-full">{{ $cuposDisponibles === 0 ? 'Anotarme en la lista de espera' : 'Inscribirme' }}</a>
        </section>

        <div class="flex min-w-0 flex-col gap-8">
            <section aria-labelledby="datos-evento">
                <h2 id="datos-evento" class="section-title">De qué se trata</h2>
                @if ($evento->descripcion !== null)
                    <p class="max-w-prose whitespace-pre-line text-base">{{ $evento->descripcion }}</p>
                @else
                    <p class="cell-empty">La organización todavía no agregó una descripción.</p>
                @endif
            </section>

            <section aria-labelledby="lugar-evento">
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
        </div>
    </div>
@endsection
