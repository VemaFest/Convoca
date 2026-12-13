@if ($sedes->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'desde', 'hasta']))
            <p class="text-base font-semibold">Ninguna sede de la papelera coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('sedes.papelera') }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">La papelera está vacía</p>
            <p class="mt-1 text-ink-muted">Las sedes que elimines aparecen acá y podés restaurarlas.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Sedes en la papelera</caption>
            <thead>
                <tr>
                    <th scope="col">Sede</th>
                    <th scope="col" class="hidden md:table-cell">Dirección</th>
                    <th scope="col" class="hidden md:table-cell">Eliminada</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sedes as $sede)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $sede->nombre_sede }}</div>
                        </td>
                        <td class="hidden md:table-cell {{ $sede->direccion === null ? 'cell-empty' : '' }}">{{ $sede->direccion ?? 'Sin dirección' }}</td>
                        <td class="hidden md:table-cell">{{ $sede->deleted_at->format('d/m/Y H:i') }}</td>
                        <td class="cell-actions">
                            @can('restore', $sede)
                                <form method="POST" action="{{ route('sedes.restaurar', $sede) }}" class="inline">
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
            Mostrando {{ $sedes->firstItem() }}–{{ $sedes->lastItem() }} de {{ $sedes->total() }}
        </p>
        {{ $sedes->withQueryString()->links() }}
    </div>
@endif
