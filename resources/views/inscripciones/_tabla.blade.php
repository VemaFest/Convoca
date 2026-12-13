@if ($inscripciones->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'estado', 'pago']))
            <p class="text-base font-semibold">Ninguna inscripción coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('eventos.inscripciones.index', $evento) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">Todavía no hay inscripciones</p>
            <p class="mt-1 text-ink-muted">Se inscribe mientras el evento está Abierto.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Inscripciones del evento</caption>
            <thead>
                <tr>
                    <th scope="col">Participante</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Pago</th>
                    <th scope="col" class="num hidden md:table-cell">Saldo</th>
                    <th scope="col" class="hidden lg:table-cell">Fecha</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($inscripciones as $inscripcion)
                    <tr>
                        <td><div class="cell-title">{{ $inscripcion->participante->nombreCompleto() }}</div></td>
                        <td><x-ui.badge :tono="$inscripcion->estado->tono()">{{ $inscripcion->estado->nombre_estado_inscripcion }}</x-ui.badge></td>
                        <td><x-ui.badge :tono="config('convoca.tonos.estado_pago.'.$inscripcion->estado_pago, 'neutral')">{{ $inscripcion->estado_pago }}</x-ui.badge></td>
                        <td class="num hidden md:table-cell">L {{ number_format((float) $inscripcion->saldo, 2) }}</td>
                        <td class="hidden lg:table-cell">{{ $inscripcion->fecha_inscripcion->format('d/m/Y') }}</td>
                        <td class="cell-actions">
                            <a href="{{ route('inscripciones.show', $inscripcion) }}" class="btn-link">Ver</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="list-footer">
        <p class="text-meta text-ink-muted">
            Mostrando {{ $inscripciones->firstItem() }}–{{ $inscripciones->lastItem() }} de {{ $inscripciones->total() }}
        </p>
        {{ $inscripciones->withQueryString()->links() }}
    </div>
@endif
