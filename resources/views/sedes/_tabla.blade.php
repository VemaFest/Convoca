@if ($sedes->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'coordenadas', 'desde', 'hasta']))
            <p class="text-base font-semibold">Ninguna sede coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('sedes.index') }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">Todavía no hay sedes</p>
            <p class="mt-1 text-ink-muted">Creá la primera para poder asignarla a tus eventos.</p>
            @can('create', App\Models\Sede::class)
                <a href="{{ route('sedes.create') }}" class="btn btn-primary mt-4" data-dialogo>Nueva sede</a>
            @endcan
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Sedes</caption>
            <thead>
                <tr>
                    <th scope="col">Sede</th>
                    <th scope="col" class="hidden md:table-cell">Dirección</th>
                    <th scope="col" class="hidden md:table-cell">Ubicación</th>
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
                        <td class="hidden md:table-cell {{ $sede->urlDelMapa() === null ? 'cell-empty' : '' }}">
                            @if ($sede->urlDelMapa() === null)
                                Sin coordenadas
                            @else
                                <a href="{{ $sede->urlDelMapa() }}" class="btn-link" target="_blank" rel="noopener">Ver en el mapa<span class="sr-only"> (se abre en otra pestaña)</span></a>
                            @endif
                        </td>
                        <td class="cell-actions">
                            @can('view', $sede)
                                <a href="{{ route('sedes.show', $sede) }}" class="btn-link">Ver</a>
                            @endcan
                            @can('update', $sede)
                                <a href="{{ route('sedes.edit', $sede) }}" class="btn-link" data-dialogo>Editar</a>
                            @endcan
                            @can('delete', $sede)
                                <a href="{{ route('sedes.eliminar', $sede) }}" class="btn-link" data-dialogo>Eliminar</a>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="list-footer">
        {{-- El conteo NO lleva data-list-status: el servidor lo redibuja en cada reemplazo de la región. --}}
        <p class="text-meta text-ink-muted">
            Mostrando {{ $sedes->firstItem() }}–{{ $sedes->lastItem() }} de {{ $sedes->total() }}
        </p>
        {{ $sedes->withQueryString()->links() }}
    </div>
@endif
