@if ($eventos->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'tipo', 'desde', 'hasta']))
            <p class="text-base font-semibold">Ningún evento de la papelera coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('eventos.papelera') }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">La papelera está vacía</p>
            <p class="mt-1 text-ink-muted">Los eventos que elimines aparecen acá y podés restaurarlos.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Eventos en la papelera</caption>
            <thead>
                <tr>
                    <th scope="col">Evento</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="hidden md:table-cell">Eliminado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($eventos as $evento)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $evento->nombre_evento }}</div>
                            <div class="text-meta text-ink-muted">{{ $evento->tipoEvento->nombre_tipo_evento }}{{ $evento->tipoEvento->trashed() ? ' (eliminado)' : '' }}</div>
                        </td>
                        <td><x-ui.badge :tono="$evento->estado->tono()">{{ $evento->estado->nombre_estado_evento }}</x-ui.badge></td>
                        <td class="hidden md:table-cell">{{ $evento->deleted_at->format('d/m/Y H:i') }}</td>
                        <td class="cell-actions">
                            @can('restore', $evento)
                                <form method="POST" action="{{ route('eventos.restaurar', $evento) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-link">Restaurar</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="list-footer">
        <p class="text-meta text-ink-muted">
            Mostrando {{ $eventos->firstItem() }}–{{ $eventos->lastItem() }} de {{ $eventos->total() }}
        </p>
        {{ $eventos->withQueryString()->links() }}
    </div>
@endif
