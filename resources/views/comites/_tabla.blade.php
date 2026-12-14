@if ($comites->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'desde', 'hasta']))
            <p class="text-base font-semibold">Ningún comité coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('eventos.comites.index', $evento) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">Este evento todavía no tiene comités</p>
            <p class="mt-1 text-ink-muted">Cada comité reúne a un equipo y sus tareas.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table table-apilada">
            <caption class="sr-only">Comités del evento</caption>
            <thead>
                <tr>
                    <th scope="col">Comité</th>
                    <th scope="col" class="hidden md:table-cell">Descripción</th>
                    <th scope="col" class="num">Equipo</th>
                    <th scope="col" class="num">Tareas</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($comites as $comite)
                    <tr>
                        <td><a href="{{ route('comites.show', $comite) }}" class="cell-title inline-flex min-h-control items-center">{{ $comite->nombre_comite }}</a></td>
                        <td class="hidden md:table-cell {{ $comite->descripcion === null ? 'cell-empty' : '' }}">{{ $comite->descripcion ?? 'Sin descripción' }}</td>
                        <td class="num" data-label="Equipo">{{ $comite->miembros_count }}</td>
                        <td class="num" data-label="Tareas">{{ $comite->tareas_count }}</td>
                        <td class="cell-actions">
                            @unless ($evento->esSoloLectura())
                                @can('update', $comite)
                                    <a href="{{ route('comites.edit', $comite) }}" class="btn-link" data-dialogo>Editar</a>
                                @endcan
                                @can('delete', $comite)
                                    <a href="{{ route('comites.eliminar', $comite) }}" class="btn-link" data-dialogo>Eliminar</a>
                                @endcan
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="list-footer">
        <p class="text-meta text-ink-muted">
            Mostrando {{ $comites->firstItem() }}–{{ $comites->lastItem() }} de {{ $comites->total() }}
        </p>
        {{ $comites->withQueryString()->links() }}
    </div>
@endif
