@if ($inscripciones->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'estado']))
            <p class="text-base font-semibold">Ningún evento coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('participantes.historial', $participante) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">Todavía no tiene inscripciones</p>
            <p class="mt-1 text-ink-muted">Se inscribe desde un evento que esté Abierto.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table table-apilada">
            <caption class="sr-only">Eventos del participante</caption>
            <thead>
                <tr>
                    <th scope="col">Evento</th>
                    <th scope="col" class="hidden lg:table-cell">Fecha</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Pago</th>
                    <th scope="col">Asistencia</th>
                    <th scope="col" class="num hidden md:table-cell">Saldo</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($inscripciones as $inscripcion)
                    <tr>
                        <td><div class="cell-title">{{ $inscripcion->evento->nombre_evento }}</div></td>
                        <td class="hidden lg:table-cell">{{ $inscripcion->evento->fecha_inicio->format('d/m/Y') }}</td>
                        <td data-label="Estado"><x-ui.badge :tono="$inscripcion->estado->tono()">{{ $inscripcion->estado->nombre_estado_inscripcion }}</x-ui.badge></td>
                        <td data-label="Pago"><x-ui.badge :tono="config('convoca.tonos.estado_pago.'.$inscripcion->estado_pago, 'neutral')">{{ $inscripcion->estado_pago }}</x-ui.badge></td>
                        <td data-label="Asistencia">
                            @if ($inscripcion->asistencia_texto === null)
                                —
                            @else
                                <x-ui.badge :tono="config('convoca.tonos.asistencia.'.$inscripcion->asistencia_texto, 'neutral')">{{ $inscripcion->asistencia_texto }}{{ $inscripcion->hora_de_entrada ? ' · '.Illuminate\Support\Carbon::parse($inscripcion->hora_de_entrada)->format('H:i') : '' }}</x-ui.badge>
                            @endif
                        </td>
                        <td class="num hidden md:table-cell">L {{ number_format((float) $inscripcion->saldo, 2) }}</td>
                        <td class="cell-actions"><a href="{{ route('inscripciones.show', $inscripcion) }}" class="btn-link">Ver</a></td>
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
