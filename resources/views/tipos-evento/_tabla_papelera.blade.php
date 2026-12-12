@if ($tipos->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'desde', 'hasta']))
            <p class="text-base font-semibold">Ningún tipo de evento de la papelera coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('tipos-evento.papelera') }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">La papelera está vacía</p>
            <p class="mt-1 text-ink-muted">Los tipos de evento que elimines aparecen acá y podés restaurarlos.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Tipos de evento en la papelera</caption>
            <thead>
                <tr>
                    <th scope="col">Tipo de evento</th>
                    <th scope="col" class="hidden md:table-cell">Eliminado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tipos as $tipo)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $tipo->nombre_tipo_evento }}</div>
                        </td>
                        <td class="hidden md:table-cell">{{ $tipo->deleted_at->format('d/m/Y H:i') }}</td>
                        <td class="cell-actions">
                            @can('restore', $tipo)
                                <form method="POST" action="{{ route('tipos-evento.restaurar', $tipo) }}" class="inline">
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
            Mostrando {{ $tipos->firstItem() }}–{{ $tipos->lastItem() }} de {{ $tipos->total() }}
        </p>
        {{ $tipos->withQueryString()->links() }}
    </div>
@endif
