@if ($eventos->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'tipo']))
            <p class="text-base font-semibold">Ningún evento coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('portal.cartelera', $organizacion->slug) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">No hay eventos con inscripciones abiertas</p>
            <p class="mt-1 text-ink-muted">Volvé a pasar más adelante.</p>
        @endif
    </div>
@else
    <ul class="divide-y divide-border">
        @foreach ($eventos as $evento)
            <li class="cartelera-fila">
                {{-- Adorno: la fecha completa va en el texto de la fila. --}}
                <p class="cartelera-fecha" aria-hidden="true">
                    <span class="cartelera-dia">{{ $evento->fecha_inicio->format('d') }}</span>
                    <span>{{ $evento->fecha_inicio->translatedFormat('M') }}</span>
                </p>
                <div class="flex min-w-0 items-center gap-3">
                    @if ($evento->logo_path)
                        <x-ui.org-logo :path="$evento->logo_path" :nombre="$evento->nombre_evento" :size="44" class="max-sm:hidden" />
                    @endif
                    <div class="min-w-0">
                        <h2 class="titulo-salida"><a href="{{ route('portal.evento', [$organizacion->slug, $evento->id_evento]) }}" class="cartelera-nombre">{{ $evento->nombre_evento }}</a></h2>
                        <p class="text-meta text-ink-muted">
                            {{ $evento->tipoEvento->nombre_tipo_evento }} · {{ $evento->fecha_inicio->format('d/m/Y H:i') }}
                            @if ($evento->sede)
                                · {{ $evento->sede->nombre_sede }}
                            @endif
                        </p>
                    </div>
                </div>
                <div class="cartelera-accion">
                    <p class="cifra">{{ $evento->costoParaMostrar() }}</p>
                    <a href="{{ route('portal.inscripcion.create', [$organizacion->slug, $evento->id_evento]) }}" class="btn btn-primary"
                       aria-label="Inscribirme a {{ $evento->nombre_evento }}">Inscribirme</a>
                </div>
            </li>
        @endforeach
    </ul>
    <div class="list-footer">
        <p class="text-meta text-ink-muted">
            Mostrando {{ $eventos->firstItem() }}–{{ $eventos->lastItem() }} de {{ $eventos->total() }}
        </p>
        {{ $eventos->withQueryString()->links() }}
    </div>
@endif
