@if ($actividades->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'desde', 'hasta']))
            <p class="text-base font-semibold">Ninguna actividad coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('eventos.actividades.index', $evento) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">La agenda está vacía</p>
            <p class="mt-1 text-ink-muted">Las actividades aparecen en orden cronológico.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Actividades de la agenda</caption>
            <thead>
                <tr>
                    <th scope="col">Horario</th>
                    <th scope="col">Actividad</th>
                    <th scope="col" class="hidden md:table-cell">Lugar</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            {{-- Un grupo por día: la consulta ya las trae en orden cronológico. --}}
            @foreach ($actividades->getCollection()->groupBy(fn ($actividad) => $actividad->fecha_hora_inicio->format('d/m/Y')) as $dia => $grupo)
            <tbody>
                <tr>
                    <th scope="rowgroup" colspan="4">{{ $dia }}</th>
                </tr>
                @foreach ($grupo as $actividad)
                    <tr>
                        <td class="whitespace-nowrap">{{ $actividad->fecha_hora_inicio->format('H:i') }}–{{ $actividad->fecha_hora_fin->format($actividad->fecha_hora_fin->isSameDay($actividad->fecha_hora_inicio) ? 'H:i' : 'd/m H:i') }}</td>
                        <td>
                            <div class="cell-title">{{ $actividad->titulo }}</div>
                            @if ($actividad->expositor !== null)
                                <div class="text-meta text-ink-muted">{{ $actividad->expositor }}</div>
                            @endif
                            @if ($actividad->fueraDelEvento())
                                <x-ui.badge tono="warning">Fuera de las fechas del evento</x-ui.badge>
                            @endif
                        </td>
                        <td class="hidden md:table-cell {{ $actividad->lugar === null ? 'cell-empty' : '' }}">{{ $actividad->lugar ?? 'Sin definir' }}</td>
                        <td class="cell-actions">
                            @unless ($evento->esSoloLectura())
                                @can('update', $actividad)
                                    <a href="{{ route('eventos.actividades.edit', [$evento, $actividad]) }}" class="btn-link" data-dialogo>Editar</a>
                                @endcan
                                @can('delete', $actividad)
                                    <a href="{{ route('eventos.actividades.eliminar', [$evento, $actividad]) }}" class="btn-link" data-dialogo>Eliminar</a>
                                @endcan
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
            @endforeach
        </table>
    </div>
    <div class="list-footer">
        <p class="text-meta text-ink-muted">
            Mostrando {{ $actividades->firstItem() }}–{{ $actividades->lastItem() }} de {{ $actividades->total() }}
        </p>
        {{ $actividades->withQueryString()->links() }}
    </div>
@endif
