@if ($inscripciones->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'estado', 'pago', 'asistencia']))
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
        <table class="table table-apilada">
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
                        <td><div class="cell-title"><a href="{{ route('inscripciones.show', $inscripcion) }}" class="inline-flex min-h-control items-center">{{ $inscripcion->participante->nombreCompleto() }}</a></div></td>
                        <td data-label="Estado"><x-ui.badge :tono="$inscripcion->estado->tono()">{{ $inscripcion->estado->nombre_estado_inscripcion }}</x-ui.badge></td>
                        <td data-label="Pago"><x-ui.badge :tono="config('convoca.tonos.estado_pago.'.$inscripcion->estado_pago, 'neutral')">{{ $inscripcion->estado_pago }}</x-ui.badge></td>
                        <td class="num hidden md:table-cell">L {{ number_format((float) $inscripcion->saldo, 2) }}</td>
                        <td class="hidden lg:table-cell">{{ $inscripcion->fecha_inscripcion->format('d/m/Y') }}</td>
                        <td class="cell-actions">
                            {{-- RN-46: se cobra una Pendiente o Confirmada con saldo, en un evento que no se canceló. --}}
                            @can('create', App\Models\Pago::class)
                                @if ((float) $inscripcion->saldo > 0 && $evento->id_estado_evento !== App\Models\EstadoEvento::CANCELADO && in_array($inscripcion->id_estado_inscripcion, [App\Models\EstadoInscripcion::PENDIENTE, App\Models\EstadoInscripcion::CONFIRMADA], true))
                                    <a href="{{ route('inscripciones.pagos.create', $inscripcion) }}" class="btn-link" aria-label="Registrar pago de {{ $inscripcion->participante->nombreCompleto() }}">Registrar pago</a>
                                @endif
                            @endcan
                            @can('cambiarEstado', $inscripcion)
                                @if ($evento->permiteCambiarInscripciones() && in_array($inscripcion->id_estado_inscripcion, [App\Models\EstadoInscripcion::PENDIENTE, App\Models\EstadoInscripcion::LISTA_ESPERA], true))
                                    <form method="POST" action="{{ route('inscripciones.estado', $inscripcion) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="estado" value="{{ App\Models\EstadoInscripcion::CONFIRMADA }}">
                                        <button type="submit" class="btn-link">{{ $inscripcion->id_estado_inscripcion === App\Models\EstadoInscripcion::LISTA_ESPERA ? 'Promover' : 'Confirmar' }}</button>
                                    </form>
                                @endif
                            @endcan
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
